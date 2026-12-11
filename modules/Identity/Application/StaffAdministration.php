<?php

declare(strict_types=1);

namespace Modules\Identity\Application;

use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\DB;
use Modules\Identity\Domain\Role;
use Modules\Identity\Domain\StaffUsername;
use Modules\Identity\Domain\Totp;
use Modules\Organization\PublicApi\Branches;
use stdClass;

final readonly class StaffAdministration
{
    public function __construct(private StaffAuthentication $auth, private Branches $branches) {}

    private function director(string $token, string $fp, int $now): ?stdClass
    {
        $actor = $this->auth->current($token, $fp, $now);
        $device = $this->auth->device($fp, $now);
        if ($actor === null || $device === null || $actor->role_code !== Role::Director->value) {
            return null;
        }
        $actor->branch_id = (int) $device->branch_id;

        return $actor;
    }

    private function permitted(stdClass $actor, string $permission): bool
    {
        return DB::table('iam_role_permissions')->where('role_code', 'director')->where('permission_code', $permission)->exists()
            && ! DB::table('iam_employee_permissions')->where('employee_id', $actor->employee_id)->where('branch_id', $actor->branch_id)
                ->where('permission_code', $permission)->where('effect', 'deny')->exists();
    }

    private function permittedAt(int $directorId, int $branch, string $permission): bool
    {
        return DB::table('iam_employee_branches')->where('employee_id', $directorId)->where('branch_id', $branch)->exists()
            && DB::table('iam_role_permissions')->where('role_code', 'director')->where('permission_code', $permission)->exists()
            && ! DB::table('iam_employee_permissions')->where('employee_id', $directorId)->where('branch_id', $branch)->where('permission_code', $permission)->where('effect', 'deny')->exists();
    }

    private function allBranchesPermitted(int $directorId, int $employeeId, string $permission): bool
    {
        $branches = DB::table('iam_employee_branches')->where('employee_id', $employeeId)->pluck('branch_id');
        if ($branches->isEmpty()) {
            return false;
        }
        foreach ($branches as $branch) {
            if (! $this->permittedAt($directorId, (int) $branch, $permission)) {
                return false;
            }
        }

        return true;
    }

    /** @return list<stdClass> */
    public function branchOptions(string $token, string $fp, int $now): array
    {
        $actor = $this->director($token, $fp, $now);
        if ($actor === null || ! $this->permitted($actor, 'staff.edit') || ! $this->permitted($actor, 'branches.manage')) {
            return [];
        }

        return array_values(array_filter($this->branches->listing(), fn (stdClass $branch): bool => $this->permittedAt((int) $actor->employee_id, (int) $branch->id, 'staff.edit')
            && $this->permittedAt((int) $actor->employee_id, (int) $branch->id, 'branches.manage')));
    }

    // Membership changes are not business permission grants. Existing explicit denies survive removal and re-addition.
    public function changeBranch(string $token, string $fp, int $employeeId, int $branchId, string $action, string $code, int $now): bool
    {
        if ($employeeId < 1 || $branchId < 1 || ! in_array($action, ['add', 'remove'], true)) {
            return false;
        }

        return DB::transaction(function () use ($token, $fp, $employeeId, $branchId, $action, $code, $now): bool {
            $this->auth->lock();
            $actor = $this->director($token, $fp, $now);
            if ($actor === null || ! $this->permitted($actor, 'staff.edit') || ! $this->permitted($actor, 'branches.manage')
                || ! $this->branches->isActive($branchId) || ! $this->permittedAt((int) $actor->employee_id, $branchId, 'staff.edit')
                || ! $this->permittedAt((int) $actor->employee_id, $branchId, 'branches.manage')) {
                return false;
            }
            $target = DB::table('iam_employees')->where('id', $employeeId)->where('role_code', '<>', 'director')->where('status', 'active')->first();
            $memberships = DB::table('iam_employee_branches')->where('employee_id', $employeeId);
            if ($target === null || ! (clone $memberships)->where('branch_id', $actor->branch_id)->exists()
                || ! $this->allBranchesPermitted((int) $actor->employee_id, $employeeId, 'staff.edit')) {
                return false;
            }
            $exists = (clone $memberships)->where('branch_id', $branchId)->exists();
            if (($action === 'add' && $exists) || ($action === 'remove' && (! $exists || $memberships->count() <= 1)) || ! $this->fresh($actor, $code, $now)) {
                return false;
            }
            if ($action === 'add') {
                DB::table('iam_employee_branches')->insert(['employee_id' => $employeeId, 'branch_id' => $branchId]);
            } else {
                (clone $memberships)->where('branch_id', $branchId)->delete();
                DB::table('iam_employee_permissions')->where('employee_id', $employeeId)->where('branch_id', $branchId)->where('effect', 'allow')->delete();
            }
            DB::table('iam_employees')->where('id', $employeeId)->increment('authorization_version');
            DB::table('iam_staff_sessions')->where('employee_id', $employeeId)->whereNull('revoked_at')->update(['revoked_at' => $now]);
            DB::table('iam_security_events')->insert(['action' => 'staff.branch.'.$action, 'subject_employee_id' => $employeeId,
                'actor_employee_id' => $actor->employee_id, 'branch_id' => $branchId, 'actor_kind' => 'director', 'occurred_at' => $now]);
            DB::table('iam_staff_sessions')->where('session_hash', $actor->session_hash)->update(['last_seen_at' => $now]);

            return true;
        }, 3);
    }

    private function fresh(stdClass $actor, string $code, int $now): bool
    {
        return $this->auth->attempt('device:'.$actor->device_id, $now)
            && $this->auth->attempt('employee:'.$actor->employee_id, $now)
            && $this->auth->consumeTotp((int) $actor->employee_id, $code, $now);
    }

    private function audit(stdClass $actor, int $subject, string $action, int $now): void
    {
        DB::table('iam_security_events')->insert(['action' => $action, 'subject_employee_id' => $subject,
            'actor_employee_id' => $actor->employee_id, 'branch_id' => $actor->branch_id, 'actor_kind' => 'employee', 'occurred_at' => $now]);
    }

    /** @return list<stdClass>|null */
    public function listing(string $token, string $fp, int $now): ?array
    {
        return DB::transaction(function () use ($token, $fp, $now): ?array {
            $this->auth->lock();
            $actor = $this->director($token, $fp, $now);
            if ($actor === null || ! $this->permitted($actor, 'staff.create')) {
                return null;
            }
            DB::table('iam_staff_sessions')->where('session_hash', $actor->session_hash)->update(['last_seen_at' => $now]);

            $rows = DB::table('iam_employees as e')->join('iam_employee_branches as b', 'b.employee_id', '=', 'e.id')
                ->where('b.branch_id', $actor->branch_id)->orderBy('e.name')->get(['e.id', 'e.name', 'e.username', 'e.role_code', 'e.status'])->all();
            foreach ($rows as $row) {
                $row->assigned_branches = DB::table('iam_employee_branches')->where('employee_id', $row->id)
                    ->whereIn('branch_id', DB::table('iam_employee_branches')->where('employee_id', $actor->employee_id)->select('branch_id'))
                    ->pluck('branch_id')->map(static fn ($id): int => (int) $id)->all();
            }

            return array_values($rows);
        }, 3);
    }

    public function create(string $token, string $fp, string $name, string $username, string $role, string $code, int $now): ?string
    {
        $name = trim($name);
        $username = StaffUsername::normalize($username);
        if ($username === null || $name === '' || strlen($name) > 120 || Role::tryFrom($role) === null || $role === 'director') {
            return null;
        }

        return DB::transaction(function () use ($token, $fp, $name, $username, $role, $code, $now): ?string {
            $this->auth->lock();
            $actor = $this->director($token, $fp, $now);
            if ($actor === null || ! $this->permitted($actor, 'staff.create') || ! $this->permitted($actor, 'roles.assign')
                || DB::table('iam_employees')->where('username', $username)->exists() || ! $this->fresh($actor, $code, $now)) {
                return null;
            }
            $id = (int) DB::table('iam_employees')->insertGetId(['name' => $name, 'username' => $username, 'role_code' => $role, 'status' => 'pending']);
            DB::table('iam_employee_branches')->insert(['employee_id' => $id, 'branch_id' => $actor->branch_id]);
            $invite = bin2hex(random_bytes(32));
            DB::table('iam_staff_activation_invites')->insert(['employee_id' => $id, 'token_hash' => hash('sha256', $invite), 'issued_by' => $actor->employee_id, 'expires_at' => $now + 1800]);
            $this->audit($actor, $id, 'staff.created', $now);

            return $invite;
        }, 3);
    }

    public function activate(string $fp, string $invite, string $password, string $secret, string $code, int $now): bool
    {
        if (! preg_match('/^[a-f0-9]{64}$/D', $invite) || strlen($password) < 14 || strlen($password) > 72 || str_contains($password, "\0") || strlen($secret) !== 20) {
            return false;
        }

        return DB::transaction(function () use ($fp, $invite, $password, $secret, $code, $now): bool {
            $this->auth->lock();
            $device = $this->auth->device($fp, $now);
            if ($device === null || ! $this->auth->attempt('device:'.$device->device_id, $now)) {
                return false;
            }
            $row = DB::table('iam_staff_activation_invites as i')->join('iam_employees as e', 'e.id', '=', 'i.employee_id')
                ->where('i.token_hash', hash('sha256', $invite))->whereNull('i.used_at')->where('i.expires_at', '>', $now)
                ->where('e.status', 'pending')->where('e.role_code', '<>', 'director')->whereNull('e.password_hash')->first(['e.id', 'i.issued_by', 'i.purpose']);
            if ($row === null || ! DB::table('iam_employee_branches')->where('employee_id', $row->id)->where('branch_id', $device->branch_id)->exists()
                || ! $this->auth->attempt('employee:'.$row->id, $now)) {
                return false;
            }
            $permission = match ($row->purpose) {
                'initial' => 'staff.create',
                'recovery' => 'staff.edit',
                default => null,
            };
            if ($permission === null || ! DB::table('iam_employees')->where('id', $row->issued_by)->where('role_code', 'director')->where('status', 'active')->exists()
                || ! DB::table('iam_employee_branches')->where('employee_id', $row->issued_by)->where('branch_id', $device->branch_id)->exists()
                || ! DB::table('iam_role_permissions')->where('role_code', 'director')->where('permission_code', $permission)->exists()
                || DB::table('iam_employee_permissions')->where('employee_id', $row->issued_by)->where('branch_id', $device->branch_id)->where('permission_code', $permission)->where('effect', 'deny')->exists()) {
                return false;
            }
            if ($row->purpose === 'recovery' && ! $this->allBranchesPermitted((int) $row->issued_by, (int) $row->id, 'staff.edit')) {
                return false;
            }
            $step = Totp::matchingStep($secret, $code, $now, null);
            if ($step === null) {
                return false;
            }
            DB::table('iam_employees')->where('id', $row->id)->update(['status' => 'active', 'password_hash' => password_hash($password, PASSWORD_BCRYPT)]);
            DB::table('iam_totp_credentials')->insert(['employee_id' => $row->id, 'encrypted_secret' => Crypt::encryptString(base64_encode($secret)), 'last_step' => $step]);
            DB::table('iam_staff_activation_invites')->where('employee_id', $row->id)->update(['used_at' => $now]);
            if ($row->purpose === 'initial') {
                DB::table('iam_employee_permissions')->insert(['employee_id' => $row->id, 'branch_id' => $device->branch_id, 'permission_code' => 'management.access', 'effect' => 'allow']);
            }
            DB::table('iam_security_events')->insert(['action' => $row->purpose === 'recovery' ? 'staff.recovered' : 'staff.activated', 'subject_employee_id' => $row->id, 'actor_employee_id' => $row->id, 'branch_id' => $device->branch_id, 'actor_kind' => 'employee', 'occurred_at' => $now]);

            return true;
        }, 3);
    }

    public function change(string $token, string $fp, int $id, string $action, string $code, int $now): ?string
    {
        return DB::transaction(function () use ($token, $fp, $id, $action, $code, $now): ?string {
            $this->auth->lock();
            $actor = $this->director($token, $fp, $now);
            $purpose = DB::table('iam_staff_activation_invites')->where('employee_id', $id)->value('purpose');
            $permission = match ($action) {
                'recover' => 'staff.edit',
                'reinvite' => $purpose === 'recovery' ? 'staff.edit' : 'staff.create',
                default => 'staff.block',
            };
            if ($actor === null || ! $this->permitted($actor, $permission)) {
                return null;
            }
            $target = DB::table('iam_employees')->where('id', $id)->where('role_code', '<>', 'director')->first();
            if ($target === null || ! DB::table('iam_employee_branches')->where('employee_id', $id)->where('branch_id', $actor->branch_id)->exists()
                || ! $this->allBranchesPermitted((int) $actor->employee_id, $id, $permission)
                || ! ((in_array($action, ['suspend', 'recover'], true) && $target->status === 'active') || ($action === 'restore' && $target->status === 'suspended') || ($action === 'reinvite' && $target->status === 'pending'))
                || ! $this->fresh($actor, $code, $now)) {
                return null;
            }
            if ($action === 'recover') {
                DB::table('iam_staff_sessions')->where('employee_id', $id)->whereNull('revoked_at')->update(['revoked_at' => $now]);
                DB::table('iam_totp_credentials')->where('employee_id', $id)->delete();
                DB::table('iam_employees')->where('id', $id)->update(['status' => 'pending', 'password_hash' => null, 'authorization_version' => (int) $target->authorization_version + 1]);
                $purpose = 'recovery';
            }
            if (in_array($action, ['reinvite', 'recover'], true)) {
                $invite = bin2hex(random_bytes(32));
                DB::table('iam_staff_activation_invites')->updateOrInsert(['employee_id' => $id], ['token_hash' => hash('sha256', $invite), 'issued_by' => $actor->employee_id, 'expires_at' => $now + 1800, 'used_at' => null, 'purpose' => $purpose === 'recovery' ? 'recovery' : 'initial']);
                $this->audit($actor, $id, $action === 'recover' ? 'staff.recovery_issued' : 'staff.reinvited', $now);

                return $invite;
            }
            DB::table('iam_employees')->where('id', $id)->update(['status' => $action === 'suspend' ? 'suspended' : 'active', 'authorization_version' => (int) $target->authorization_version + 1]);
            DB::table('iam_staff_sessions')->where('employee_id', $id)->whereNull('revoked_at')->update(['revoked_at' => $now]);
            $this->audit($actor, $id, 'staff.'.$action, $now);

            return '';
        }, 3);
    }
}
