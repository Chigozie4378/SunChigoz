<?php

declare(strict_types=1);

namespace Modules\Identity\Application;

use Illuminate\Support\Facades\DB;
use Modules\Identity\Domain\DeviceCredential;
use Modules\Identity\Domain\Role;
use Modules\Organization\PublicApi\Branches;

final readonly class DeviceEnrollment
{
    public function __construct(private StaffAuthentication $auth, private Branches $branches) {}

    private function directorCanApprove(int $employeeId, int $branchId): bool
    {
        return $this->branches->isActive($branchId)
            && DB::table('iam_employees')->where('id', $employeeId)->where('role_code', Role::Director->value)->where('status', 'active')->exists()
            && DB::table('iam_employee_branches')->where('employee_id', $employeeId)->where('branch_id', $branchId)->exists()
            && DB::table('iam_role_permissions')->where('role_code', Role::Director->value)->where('permission_code', 'devices.approve')->exists()
            && ! DB::table('iam_employee_permissions')->where('employee_id', $employeeId)->where('branch_id', $branchId)
                ->where('permission_code', 'devices.approve')->where('effect', 'deny')->exists();
    }

    public function issue(string $token, string $fingerprint, string $code, int $now, ?int $branchId = null): ?string
    {
        return DB::transaction(function () use ($token, $fingerprint, $code, $now, $branchId): ?string {
            $this->auth->lock();
            $actor = $this->auth->current($token, $fingerprint, $now);
            $device = $this->auth->device($fingerprint, $now);
            $targetBranch = $branchId ?? (int) ($device->branch_id ?? 0);
            if ($actor === null || $device === null || ! $this->directorCanApprove((int) $actor->employee_id, (int) $device->branch_id)
                || ! $this->directorCanApprove((int) $actor->employee_id, $targetBranch)
                || ! $this->auth->attempt('device:'.$actor->device_id, $now) || ! $this->auth->attempt('employee:'.$actor->employee_id, $now)
                || ! $this->auth->consumeTotp((int) $actor->employee_id, $code, $now)) {
                return null;
            }
            $invite = bin2hex(random_bytes(32));
            DB::table('iam_device_invites')->insert([
                'token_hash' => hash('sha256', $invite), 'branch_id' => $targetBranch,
                'issued_by' => $actor->employee_id, 'expires_at' => $now + 1800,
            ]);
            DB::table('iam_security_events')->insert([
                'action' => 'device.invitation_issued', 'subject_employee_id' => $actor->employee_id,
                'branch_id' => $targetBranch, 'actor_kind' => 'director', 'occurred_at' => $now,
            ]);
            DB::table('iam_staff_sessions')->where('session_hash', $actor->session_hash)->update(['last_seen_at' => $now]);

            return $invite;
        }, 3);
    }

    // This object must be built from the actual TLS peer, never from a browser-uploaded certificate.
    public function submit(DeviceCredential $credential, string $invite, string $name, int $now): bool
    {
        $name = trim($name);
        if (! preg_match('/^[a-f0-9]{64}$/D', $invite) || $name === '' || strlen($name) > 120
            || preg_match('/[\x00-\x1f\x7f]/', $name) || $credential->validFrom > $now || $credential->expiresAt <= $now) {
            return false;
        }

        return DB::transaction(function () use ($credential, $invite, $name, $now): bool {
            $this->auth->lock();
            if (! $this->auth->attempt('enroll:'.$credential->sha256, $now)) {
                return false;
            }
            $hash = hash('sha256', $invite);
            $row = DB::table('iam_device_invites')->where('token_hash', $hash)->lockForUpdate()->first();
            if ($row === null || $row->used_at !== null || (int) $row->expires_at <= $now
                || ! $this->directorCanApprove((int) $row->issued_by, (int) $row->branch_id)
                || DB::table('iam_device_certificates')->where('sha256', $credential->sha256)->exists()) {
                return false;
            }
            $deviceId = DB::table('iam_devices')->insertGetId(['name' => $name, 'branch_id' => $row->branch_id, 'status' => 'pending']);
            DB::table('iam_device_certificates')->insert([
                'device_id' => $deviceId, 'sha256' => $credential->sha256, 'serial' => $credential->serial,
                'valid_from' => $credential->validFrom, 'expires_at' => $credential->expiresAt, 'status' => 'pending',
            ]);
            DB::table('iam_device_invites')->where('token_hash', $hash)->update(['used_at' => $now, 'device_id' => $deviceId]);
            DB::table('iam_security_events')->insert([
                'action' => 'device.request:'.$deviceId, 'subject_employee_id' => $row->issued_by,
                'branch_id' => $row->branch_id, 'actor_kind' => 'enrollment', 'occurred_at' => $now,
            ]);

            return true;
        }, 3);
    }
}
