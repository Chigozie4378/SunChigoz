<?php

declare(strict_types=1);

namespace Modules\Identity\Application;

use Illuminate\Support\Facades\DB;
use Modules\Identity\Domain\Role;
use Modules\Organization\PublicApi\Branches;
use stdClass;

final readonly class DirectorDevices
{
    public function __construct(private StaffAuthentication $auth, private Branches $branches) {}

    /** @return list<stdClass>|null */
    public function listing(string $token, string $fingerprint, int $now): ?array
    {
        return DB::transaction(function () use ($token, $fingerprint, $now): ?array {
            $this->auth->lock();
            $actor = $this->auth->current($token, $fingerprint, $now);
            if ($actor === null || $actor->role_code !== Role::Director->value) {
                return null;
            }
            DB::table('iam_staff_sessions')->where('session_hash', $actor->session_hash)->update(['last_seen_at' => $now]);
            $rows = DB::table('iam_devices as d')
                ->leftJoin('iam_device_certificates as c', 'c.device_id', '=', 'd.id')
                ->whereIn('d.branch_id', DB::table('iam_employee_branches')->where('employee_id', $actor->employee_id)->select('branch_id'))
                ->orderBy('d.id')->get(['d.id', 'd.name', 'd.status', 'd.branch_id', 'c.sha256 as fingerprint', 'c.expires_at'])->all();

            foreach ($rows as $row) {
                $row->branch_name = $this->branches->name((int) $row->branch_id) ?? 'Unavailable branch';
                $row->is_current = (int) $row->id === (int) $actor->device_id;
            }

            return array_values($rows);
        }, 3);
    }

    public function change(string $token, string $fingerprint, int $deviceId, string $action, string $code, int $now): bool
    {
        if ($deviceId < 1 || ! in_array($action, ['approve', 'revoke'], true)) {
            return false;
        }

        return DB::transaction(function () use ($token, $fingerprint, $deviceId, $action, $code, $now): bool {
            $this->auth->lock();
            $actor = $this->auth->current($token, $fingerprint, $now);
            if ($actor === null || $actor->role_code !== Role::Director->value || (int) $actor->device_id === $deviceId) {
                return false;
            }
            // The protected action is explicitly non-delegable. An explicit deny remains respected.
            $target = DB::table('iam_devices')->where('id', $deviceId)->lockForUpdate()->first();
            if ($target === null || ! $this->branches->isActive((int) $target->branch_id)
                || ! DB::table('iam_employee_branches')->where('employee_id', $actor->employee_id)->where('branch_id', $target->branch_id)->exists()
                || ! DB::table('iam_role_permissions')->where('role_code', Role::Director->value)->where('permission_code', 'devices.'.$action)->exists()
                || DB::table('iam_employee_permissions')->where('employee_id', $actor->employee_id)->where('branch_id', $target->branch_id)
                    ->where('permission_code', 'devices.'.$action)->where('effect', 'deny')->exists()) {
                return false;
            }
            if ($action === 'approve') {
                if ($target->status !== 'pending' || DB::table('iam_device_certificates')->where('device_id', $deviceId)->count() !== 1
                    || ! DB::table('iam_device_certificates')->where('device_id', $deviceId)->where('status', 'pending')
                        ->where('valid_from', '<=', $now)->where('expires_at', '>', $now)->exists()) {
                    return false;
                }
            } elseif (! in_array($target->status, ['pending', 'approved'], true)) {
                return false;
            }
            if (! $this->auth->attempt('device:'.$actor->device_id, $now) || ! $this->auth->attempt('employee:'.$actor->employee_id, $now)
                || ! $this->auth->consumeTotp((int) $actor->employee_id, $code, $now)) {
                return false;
            }
            // No changes without a newly consumed code; action and audit commit together.
            DB::table('iam_devices')->where('id', $deviceId)->update(['status' => $action === 'approve' ? 'approved' : 'revoked']);
            DB::table('iam_device_certificates')->where('device_id', $deviceId)->update(['status' => $action === 'approve' ? 'active' : 'revoked']);
            if ($action === 'revoke') {
                DB::table('iam_device_terminals')->where('device_id', $deviceId)->delete();
                DB::table('iam_staff_sessions')->where('device_id', $deviceId)->whereNull('revoked_at')->update(['revoked_at' => $now]);
            }
            DB::table('iam_security_events')->insert([
                'action' => 'device.'.$action.':'.$deviceId, 'subject_employee_id' => $actor->employee_id,
                'branch_id' => $target->branch_id, 'actor_kind' => 'director', 'occurred_at' => $now,
            ]);
            DB::table('iam_staff_sessions')->where('session_hash', $actor->session_hash)->update(['last_seen_at' => $now]);

            return true;
        }, 3);
    }

    // A replacement is a separately enrolled TLS peer. The current device can never be retired here.
    public function replace(string $token, string $fingerprint, int $oldId, int $newId, string $code, int $now): bool
    {
        if ($oldId < 1 || $newId < 1 || $oldId === $newId) {
            return false;
        }

        return DB::transaction(function () use ($token, $fingerprint, $oldId, $newId, $code, $now): bool {
            $this->auth->lock();
            $actor = $this->auth->current($token, $fingerprint, $now);
            if ($actor === null || $actor->role_code !== Role::Director->value || (int) $actor->device_id === $oldId) {
                return false;
            }
            $old = DB::table('iam_devices')->where('id', $oldId)->lockForUpdate()->first();
            $new = DB::table('iam_devices')->where('id', $newId)->lockForUpdate()->first();
            if ($old === null || $new === null || $old->status !== 'approved' || $new->status !== 'pending'
                || (int) $old->branch_id !== (int) $new->branch_id || ! $this->branches->isActive((int) $old->branch_id)
                || ! DB::table('iam_employee_branches')->where('employee_id', $actor->employee_id)->where('branch_id', $old->branch_id)->exists()) {
                return false;
            }
            foreach (['devices.approve', 'devices.revoke'] as $permission) {
                if (! DB::table('iam_role_permissions')->where('role_code', Role::Director->value)->where('permission_code', $permission)->exists()
                    || DB::table('iam_employee_permissions')->where('employee_id', $actor->employee_id)->where('branch_id', $old->branch_id)
                        ->where('permission_code', $permission)->where('effect', 'deny')->exists()) {
                    return false;
                }
            }
            if (DB::table('iam_device_certificates')->where('device_id', $newId)->count() !== 1
                || ! DB::table('iam_device_certificates')->where('device_id', $newId)->where('status', 'pending')
                    ->where('valid_from', '<=', $now)->where('expires_at', '>', $now)->exists()
                || DB::table('iam_device_terminals')->where('device_id', $newId)->exists()
                || ! $this->auth->attempt('device:'.$actor->device_id, $now) || ! $this->auth->attempt('employee:'.$actor->employee_id, $now)
                || ! $this->auth->consumeTotp((int) $actor->employee_id, $code, $now)) {
                return false;
            }
            DB::table('iam_devices')->where('id', $oldId)->update(['status' => 'revoked']);
            DB::table('iam_device_certificates')->where('device_id', $oldId)->update(['status' => 'revoked']);
            DB::table('iam_staff_sessions')->where('device_id', $oldId)->whereNull('revoked_at')->update(['revoked_at' => $now]);
            DB::table('iam_device_terminals')->where('device_id', $oldId)->delete();
            DB::table('iam_devices')->where('id', $newId)->update(['status' => 'approved']);
            DB::table('iam_device_certificates')->where('device_id', $newId)->update(['status' => 'active']);
            DB::table('iam_security_events')->insert([
                'action' => 'device.replace:'.$oldId.':'.$newId, 'subject_employee_id' => $actor->employee_id,
                'branch_id' => $old->branch_id, 'actor_kind' => 'director', 'occurred_at' => $now,
            ]);
            DB::table('iam_staff_sessions')->where('session_hash', $actor->session_hash)->update(['last_seen_at' => $now]);

            return true;
        }, 3);
    }
}
