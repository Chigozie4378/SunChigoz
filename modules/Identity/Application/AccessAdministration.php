<?php

declare(strict_types=1);

namespace Modules\Identity\Application;

use Illuminate\Support\Facades\DB;
use Modules\Identity\Domain\PermissionCatalog;
use Modules\Identity\Domain\Role;
use Modules\Identity\Domain\SessionWindow;
use Modules\Identity\Domain\StaffUsername;
use stdClass;

final readonly class AccessAdministration
{
    public function __construct(private StaffAuthentication $auth) {}

    private function permitted(stdClass $actor, int $branch, string $permission): bool
    {
        return $actor->role_code === Role::Director->value
            && DB::table('iam_role_permissions')->where('role_code', 'director')->where('permission_code', $permission)->exists()
            && ! DB::table('iam_employee_permissions')->where('employee_id', $actor->employee_id)->where('branch_id', $branch)
                ->where('permission_code', $permission)->where('effect', 'deny')->exists();
    }

    private function allRoleBranchesPermitted(stdClass $actor, int $employee): bool
    {
        $branches = DB::table('iam_employee_branches')->where('employee_id', $employee)->pluck('branch_id');
        if ($branches->isEmpty()) {
            return false;
        }
        foreach ($branches as $branch) {
            if (! DB::table('iam_employee_branches')->where('employee_id', $actor->employee_id)->where('branch_id', $branch)->exists()
                || ! $this->permitted($actor, (int) $branch, 'roles.assign')) {
                return false;
            }
        }

        return true;
    }

    private function fresh(stdClass $actor, string $code, int $now): bool
    {
        return $this->auth->attempt('device:'.$actor->device_id, $now)
            && $this->auth->attempt('employee:'.$actor->employee_id, $now)
            && $this->auth->consumeTotp((int) $actor->employee_id, $code, $now);
    }

    private function audit(stdClass $actor, int $subject, int $branch, string $action, int $now): void
    {
        DB::table('iam_security_events')->insert(['action' => $action, 'subject_employee_id' => $subject,
            'actor_employee_id' => $actor->employee_id, 'branch_id' => $branch, 'actor_kind' => 'employee', 'occurred_at' => $now]);
    }

    private function invalidate(int $employee, int $now): void
    {
        DB::table('iam_employees')->where('id', $employee)->increment('authorization_version');
        DB::table('iam_staff_sessions')->where('employee_id', $employee)->whereNull('revoked_at')->update(['revoked_at' => $now]);
    }

    /** @return array{staff:list<stdClass>,roleAllowed:bool,workspaceAllowed:bool}|null */
    public function listing(string $token, string $fp, int $now): ?array
    {
        return DB::transaction(function () use ($token, $fp, $now): ?array {
            $this->auth->lock();
            $actor = $this->auth->current($token, $fp, $now);
            $device = $this->auth->device($fp, $now);
            if ($actor === null || $device === null) {
                return null;
            }
            $branch = (int) $device->branch_id;
            $roleAllowed = $this->permitted($actor, $branch, 'roles.assign');
            $workspaceAllowed = $this->permitted($actor, $branch, 'roles.permissions.update');
            if (! $roleAllowed && ! $workspaceAllowed) {
                return null;
            }
            DB::table('iam_staff_sessions')->where('session_hash', $actor->session_hash)->update(['last_seen_at' => $now]);
            $rows = DB::table('iam_employees as e')->join('iam_employee_branches as b', 'b.employee_id', '=', 'e.id')
                ->leftJoin('iam_employee_permissions as p', function ($join): void {
                    $join->on('p.employee_id', '=', 'e.id')->on('p.branch_id', '=', 'b.branch_id')->where('p.permission_code', PermissionCatalog::WORKSPACE);
                })
                ->where('b.branch_id', $branch)->where('e.role_code', '<>', 'director')
                ->orderBy('e.name')->get(['e.id', 'e.name', 'e.username', 'e.role_code', 'e.status', 'p.effect']);

            foreach ($rows as $row) {
                $row->role_change_allowed = $roleAllowed && $this->allRoleBranchesPermitted($actor, (int) $row->id);
                $row->pricing_effect = DB::table('iam_employee_permissions')->where('employee_id', $row->id)->where('branch_id', $branch)->where('permission_code', 'pricing.propose')->value('effect');
            }

            return ['staff' => array_values($rows->all()), 'roleAllowed' => $roleAllowed, 'workspaceAllowed' => $workspaceAllowed];
        }, 3);
    }

    public function change(string $token, string $fp, int $id, string $action, string $value, string $code, int $now): bool
    {
        if ($id < 1 || ! in_array($action, ['role', 'workspace', 'pricing'], true)
            || ($action === 'role' && (Role::tryFrom($value) === null || $value === Role::Director->value))
            || ($action !== 'role' && ! in_array($value, ['allow', 'deny', 'inherit'], true))) {
            return false;
        }

        return DB::transaction(function () use ($token, $fp, $id, $action, $value, $code, $now): bool {
            $this->auth->lock();
            $actor = $this->auth->current($token, $fp, $now);
            $device = $this->auth->device($fp, $now);
            if ($actor === null || $device === null || ! $this->permitted($actor, (int) $device->branch_id, $action === 'role' ? 'roles.assign' : 'roles.permissions.update')) {
                return false;
            }
            $branch = (int) $device->branch_id;
            $target = DB::table('iam_employees')->where('id', $id)->where('role_code', '<>', 'director')->first();
            if ($target === null || ! in_array($target->status, ['pending', 'active', 'suspended'], true)
                || ! DB::table('iam_employee_branches')->where('employee_id', $id)->where('branch_id', $branch)->exists()
                || ($action === 'role' && ! $this->allRoleBranchesPermitted($actor, $id))) {
                return false;
            }
            if ($action === 'pricing' && ($target->role_code !== 'manager' || $target->status !== 'active')) {
                return false;
            }
            $permissionCode = $action === 'pricing' ? 'pricing.propose' : PermissionCatalog::WORKSPACE;
            $permission = DB::table('iam_employee_permissions')->where('employee_id', $id)->where('branch_id', $branch)->where('permission_code', $permissionCode);
            $old = $action === 'role' ? (string) $target->role_code : (string) ($permission->value('effect') ?? 'inherit');
            if ($old === $value || ($action === 'workspace' && ($target->status === 'pending' || $target->password_hash === null)) || ! $this->fresh($actor, $code, $now)) {
                return false;
            }
            if ($action === 'role') {
                DB::table('iam_employees')->where('id', $id)->update(['role_code' => $value]);
                DB::table('iam_employee_permissions')->where('employee_id', $id)->where('permission_code', 'pricing.propose')->delete();
            } elseif ($value === 'inherit') {
                $permission->delete();
            } else {
                DB::table('iam_employee_permissions')->updateOrInsert(['employee_id' => $id, 'branch_id' => $branch,
                    'permission_code' => $permissionCode], ['effect' => $value]);
            }
            $this->invalidate($id, $now);
            $this->audit($actor, $id, $branch, 'staff.'.$action.'.'.$old.'.'.$value, $now);

            return true;
        }, 3);
    }

    public function username(string $token, string $fp, string $password, string $username, string $code, int $now): bool
    {
        $username = StaffUsername::normalize($username);
        if ($username === null || strlen($password) < 14 || strlen($password) > 72 || str_contains($password, "\0")) {
            return false;
        }

        return DB::transaction(function () use ($token, $fp, $password, $username, $code, $now): bool {
            $this->auth->lock();
            $actor = $this->auth->current($token, $fp, $now);
            $device = $this->auth->device($fp, $now);
            if ($actor === null || $device === null || ! $this->auth->attempt('device:'.$actor->device_id, $now)
                || ! $this->auth->attempt('employee:'.$actor->employee_id, $now)) {
                return false;
            }
            $row = DB::table('iam_employees')->where('id', $actor->employee_id)->first();
            if ($row === null || ! is_string($row->password_hash) || ! password_verify($password, $row->password_hash)
                || DB::table('iam_employees')->where('username', $username)->exists() || ! $this->auth->consumeTotp((int) $actor->employee_id, $code, $now)) {
                return false;
            }
            DB::table('iam_employees')->where('id', $actor->employee_id)->update(['username' => $username]);
            DB::table('iam_director_recovery_tokens')->where('employee_id', $actor->employee_id)->delete();
            $this->invalidate((int) $actor->employee_id, $now);
            $this->audit($actor, (int) $actor->employee_id, (int) $device->branch_id, 'staff.username_changed', $now);

            return true;
        }, 3);
    }

    /** @return list<stdClass> */
    private function ownSessions(stdClass $actor, int $now): array
    {
        return array_values(DB::table('iam_staff_sessions as s')->join('iam_devices as d', 'd.id', '=', 's.device_id')
            ->where('s.employee_id', $actor->employee_id)->whereNull('s.revoked_at')->whereNotNull('s.mfa_verified_at')
            ->where('s.authenticated_at', '>', $now - SessionWindow::ABSOLUTE_SECONDS)
            ->where('s.last_seen_at', '>', $now - SessionWindow::IDLE_SECONDS)
            ->orderByDesc('s.last_seen_at')->limit(100)->get(['s.session_hash', 's.authenticated_at', 's.last_seen_at', 'd.name'])->all());
    }

    /** @return list<stdClass>|null */
    public function sessions(string $token, string $fp, int $now): ?array
    {
        return DB::transaction(function () use ($token, $fp, $now): ?array {
            $this->auth->lock();
            $actor = $this->auth->current($token, $fp, $now);
            if ($actor === null) {
                return null;
            }
            DB::table('iam_staff_sessions')->where('session_hash', $actor->session_hash)->update(['last_seen_at' => $now]);
            $rows = $this->ownSessions($actor, $now);
            foreach ($rows as $row) {
                $row->current = hash_equals((string) $actor->session_hash, (string) $row->session_hash);
                $row->selector = hash_hmac('sha256', (string) $row->session_hash, $token);
                unset($row->session_hash);
            }

            return $rows;
        }, 3);
    }

    public function revokeSession(string $token, string $fp, string $selector, string $code, int $now): bool
    {
        if (preg_match('/^[a-f0-9]{64}$/D', $selector) !== 1) {
            return false;
        }

        return DB::transaction(function () use ($token, $fp, $selector, $code, $now): bool {
            $this->auth->lock();
            $actor = $this->auth->current($token, $fp, $now);
            $device = $this->auth->device($fp, $now);
            if ($actor === null || $device === null) {
                return false;
            }
            foreach ($this->ownSessions($actor, $now) as $row) {
                if (! hash_equals(hash_hmac('sha256', (string) $row->session_hash, $token), $selector)) {
                    continue;
                }
                if (hash_equals((string) $actor->session_hash, (string) $row->session_hash) || ! $this->fresh($actor, $code, $now)) {
                    return false;
                }
                DB::table('iam_staff_sessions')->where('employee_id', $actor->employee_id)->where('session_hash', $row->session_hash)->update(['revoked_at' => $now]);
                $this->audit($actor, (int) $actor->employee_id, (int) $device->branch_id, 'staff.session_revoked', $now);

                return true;
            }

            return false;
        }, 3);
    }
}
