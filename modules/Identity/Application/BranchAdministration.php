<?php

declare(strict_types=1);

namespace Modules\Identity\Application;

use Illuminate\Support\Facades\DB;
use Modules\Organization\PublicApi\Branches;
use stdClass;

final readonly class BranchAdministration
{
    public function __construct(private StaffAuthentication $auth, private Branches $branches) {}

    private function director(string $token, string $fp, int $now): ?stdClass
    {
        $actor = $this->auth->current($token, $fp, $now);
        $device = $this->auth->device($fp, $now);
        if ($actor === null || $device === null || $actor->role_code !== 'director') {
            return null;
        }
        $actor->branch_id = (int) $device->branch_id;

        return $this->permitted($actor, $actor->branch_id) ? $actor : null;
    }

    private function permitted(stdClass $actor, int $branch): bool
    {
        return $this->branches->isActive($branch)
            && DB::table('iam_employee_branches')->where('employee_id', $actor->employee_id)->where('branch_id', $branch)->exists()
            && DB::table('iam_role_permissions')->where('role_code', 'director')->where('permission_code', 'branches.manage')->exists()
            && ! DB::table('iam_employee_permissions')->where('employee_id', $actor->employee_id)->where('branch_id', $branch)->where('permission_code', 'branches.manage')->where('effect', 'deny')->exists();
    }

    private function fresh(stdClass $actor, string $otp, int $now): bool
    {
        return $this->auth->attempt('device:'.$actor->device_id, $now)
            && $this->auth->attempt('employee:'.$actor->employee_id, $now)
            && $this->auth->consumeTotp((int) $actor->employee_id, $otp, $now);
    }

    private function audit(stdClass $actor, int $branch, string $action, int $now): void
    {
        DB::table('iam_security_events')->insert(['action' => $action, 'subject_employee_id' => $actor->employee_id,
            'actor_employee_id' => $actor->employee_id, 'branch_id' => $branch, 'actor_kind' => 'director', 'occurred_at' => $now]);
        DB::table('iam_staff_sessions')->where('session_hash', $actor->session_hash)->whereNull('revoked_at')->update(['last_seen_at' => $now]);
    }

    /** @return list<stdClass>|null */
    public function listing(string $token, string $fp, int $now): ?array
    {
        return DB::transaction(function () use ($token, $fp, $now): ?array {
            $this->auth->lock();
            $actor = $this->director($token, $fp, $now);
            if ($actor === null) {
                return null;
            }
            $rows = [];
            foreach ($this->branches->listing() as $branch) {
                if (! $this->permitted($actor, (int) $branch->id)) {
                    continue;
                }
                $branch->terminals = $this->branches->terminals((int) $branch->id);
                $branch->devices = DB::table('iam_devices as d')->leftJoin('iam_device_terminals as t', 't.device_id', '=', 'd.id')
                    ->where('d.branch_id', $branch->id)->where('d.status', 'approved')->orderBy('d.name')->get(['d.id', 'd.name', 't.terminal_id'])->all();
                $rows[] = $branch;
            }
            DB::table('iam_staff_sessions')->where('session_hash', $actor->session_hash)->update(['last_seen_at' => $now]);

            return $rows;
        }, 3);
    }

    private function labelValid(string $value): bool
    {
        return $value !== '' && strlen($value) <= 120 && ! preg_match('/[\x00-\x1f\x7f]/', $value);
    }

    public function createBranch(string $token, string $fp, string $code, string $name, string $warehouse, string $otp, int $now): bool
    {
        $code = strtoupper(trim($code));
        $name = trim($name);
        $warehouse = trim($warehouse);
        if (! preg_match('/^[A-Z0-9][A-Z0-9_-]{0,31}$/D', $code) || ! $this->labelValid($name) || ! $this->labelValid($warehouse)) {
            return false;
        }

        return DB::transaction(function () use ($token, $fp, $code, $name, $warehouse, $otp, $now): bool {
            $this->auth->lock();
            $actor = $this->director($token, $fp, $now);
            if ($actor === null || ! $this->fresh($actor, $otp, $now)) {
                return false;
            }
            $id = $this->branches->create($code, $name, $warehouse);
            if ($id === null) {
                return false;
            }
            DB::table('iam_employee_branches')->insert(['employee_id' => $actor->employee_id, 'branch_id' => $id]);
            $this->audit($actor, $id, 'branch.created:'.$id, $now);

            return true;
        }, 3);
    }

    public function createTerminal(string $token, string $fp, int $branch, string $code, string $name, string $otp, int $now): bool
    {
        $code = strtoupper(trim($code));
        $name = trim($name);
        if (! preg_match('/^[A-Z0-9][A-Z0-9_-]{0,31}$/D', $code) || ! $this->labelValid($name)) {
            return false;
        }

        return DB::transaction(function () use ($token, $fp, $branch, $code, $name, $otp, $now): bool {
            $this->auth->lock();
            $actor = $this->director($token, $fp, $now);
            if ($actor === null || ! $this->permitted($actor, $branch) || ! $this->fresh($actor, $otp, $now)) {
                return false;
            }
            $id = $this->branches->createTerminal($branch, $code, $name);
            if ($id === null) {
                return false;
            }
            $this->audit($actor, $branch, 'terminal.created:'.$id, $now);

            return true;
        }, 3);
    }

    public function assignTerminal(string $token, string $fp, int $deviceId, int $terminalId, string $otp, int $now): bool
    {
        if ($deviceId < 1 || $terminalId < 0) {
            return false;
        }

        return DB::transaction(function () use ($token, $fp, $deviceId, $terminalId, $otp, $now): bool {
            $this->auth->lock();
            $actor = $this->director($token, $fp, $now);
            $device = DB::table('iam_devices')->where('id', $deviceId)->where('status', 'approved')->first();
            if ($actor === null || $device === null || ! $this->permitted($actor, (int) $device->branch_id)
                || ($terminalId !== 0 && (! $this->branches->terminalBelongs($terminalId, (int) $device->branch_id)
                    || DB::table('iam_device_terminals')->where('terminal_id', $terminalId)->where('device_id', '<>', $deviceId)->exists()))
                || ! $this->fresh($actor, $otp, $now)) {
                return false;
            }
            $old = DB::table('iam_device_terminals')->where('device_id', $deviceId)->value('terminal_id');
            if ((int) $old === $terminalId) {
                return false;
            }
            if ($terminalId === 0) {
                DB::table('iam_device_terminals')->where('device_id', $deviceId)->delete();
            } else {
                DB::table('iam_device_terminals')->updateOrInsert(['device_id' => $deviceId], ['terminal_id' => $terminalId]);
            }
            DB::table('iam_staff_sessions')->where('device_id', $deviceId)->whereNull('revoked_at')->update(['revoked_at' => $now]);
            // Numeric IDs bounded by the database; the fixed action remains within the audit field width.
            $this->audit($actor, (int) $device->branch_id, 'terminal.assign:'.$deviceId.':'.$terminalId, $now);

            return true;
        }, 3);
    }
}
