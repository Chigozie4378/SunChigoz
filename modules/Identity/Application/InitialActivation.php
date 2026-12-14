<?php

declare(strict_types=1);

namespace Modules\Identity\Application;

use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\DB;
use Modules\Identity\Domain\DeviceCredential;
use Modules\Identity\Domain\StaffUsername;
use Modules\Identity\Domain\Totp;
use Modules\Organization\PublicApi\Branches;

final readonly class InitialActivation
{
    public function __construct(private StaffAuthentication $auth, private Branches $branches) {}

    // Local bootstrap only. No web route may invoke this service.
    public function activate(DeviceCredential $credential, string $username, string $password, string $secret, string $code, int $now): bool
    {
        $username = StaffUsername::normalize($username);
        if ($username === null || strlen($password) < 14 || strlen($password) > 72 || str_contains($password, "\0") || strlen($secret) !== 20) {
            return false;
        }
        $step = Totp::matchingStep($secret, $code, $now, null);
        if ($step === null || $credential->validFrom > $now || $credential->expiresAt <= $now) {
            return false;
        }
        $hash = password_hash($password, PASSWORD_BCRYPT);

        return DB::transaction(function () use ($credential, $username, $hash, $secret, $step, $now): bool {
            $this->auth->lock();
            $marker = DB::table('iam_initialization')->where('id', 1)->first();
            $employee = DB::table('iam_employees')->where('role_code', 'director')->where('status', 'pending')->first();
            $device = DB::table('iam_devices')->where('status', 'pending')->first();
            $cert = DB::table('iam_device_certificates')->where('sha256', $credential->sha256)->where('status', 'pending')->first();
            if ($marker === null || $marker->completed_at === null || $employee === null || $device === null || $cert === null
                || $employee->password_hash !== null || $employee->username !== null
                || DB::table('iam_employees')->count() !== 1 || DB::table('iam_devices')->count() !== 1
                || DB::table('iam_device_certificates')->count() !== 1 || DB::table('iam_staff_sessions')->exists()
                || DB::table('iam_totp_credentials')->exists() || DB::table('iam_role_permissions')->exists()
                || DB::table('iam_employee_permissions')->exists() || DB::table('iam_device_invites')->exists()
                || (int) $cert->device_id !== (int) $device->id || $cert->serial !== $credential->serial
                || (int) $cert->valid_from !== $credential->validFrom || (int) $cert->expires_at !== $credential->expiresAt
                || ! $this->branches->isActive((int) $device->branch_id)
                || DB::table('iam_employee_branches')->where('employee_id', $employee->id)->count() !== 1
                || ! DB::table('iam_employee_branches')->where('employee_id', $employee->id)->where('branch_id', $device->branch_id)->exists()) {
                return false;
            }
            DB::table('iam_employees')->where('id', $employee->id)->update(['username' => $username, 'password_hash' => $hash, 'status' => 'active']);
            DB::table('iam_totp_credentials')->insert(['employee_id' => $employee->id, 'encrypted_secret' => Crypt::encryptString(base64_encode($secret)), 'last_step' => $step]);
            DB::table('iam_devices')->where('id', $device->id)->update(['status' => 'approved']);
            DB::table('iam_device_certificates')->where('id', $cert->id)->update(['status' => 'active']);
            foreach (['management.access', 'devices.approve', 'devices.revoke', 'staff.create', 'staff.block', 'roles.assign', 'roles.permissions.update', 'branches.manage', 'staff.edit', 'catalogue.read', 'catalogue.manage', 'purchases.read', 'purchases.manage', 'pricing.propose'] as $permission) {
                DB::table('iam_role_permissions')->insert(['role_code' => 'director', 'permission_code' => $permission]);
            }
            DB::table('iam_security_events')->insert([
                'action' => 'initial_director.activated', 'subject_employee_id' => $employee->id,
                'branch_id' => $device->branch_id, 'actor_kind' => 'local_bootstrap', 'occurred_at' => $now,
            ]);

            return true;
        }, 3);
    }
}
