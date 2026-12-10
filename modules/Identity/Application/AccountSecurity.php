<?php

declare(strict_types=1);

namespace Modules\Identity\Application;

use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\DB;
use Modules\Identity\Domain\Totp;

final readonly class AccountSecurity
{
    public function __construct(private StaffAuthentication $auth) {}

    public function change(string $token, string $fp, string $password, string $oldCode, string $action, string $newPassword, string $secret, string $newCode, int $now): bool
    {
        if (strlen($password) > 72 || str_contains($password, "\0") || ! in_array($action, ['password', 'mfa'], true)) {
            return false;
        }
        if ($action === 'password' && (strlen($newPassword) < 14 || strlen($newPassword) > 72 || str_contains($newPassword, "\0") || hash_equals($password, $newPassword))) {
            return false;
        }
        $step = $action === 'mfa' && strlen($secret) === 20 ? Totp::matchingStep($secret, $newCode, $now, null) : null;
        if ($action === 'mfa' && $step === null) {
            return false;
        }

        return DB::transaction(function () use ($token, $fp, $password, $oldCode, $action, $newPassword, $secret, $step, $now): bool {
            $this->auth->lock();
            $actor = $this->auth->current($token, $fp, $now);
            $device = $this->auth->device($fp, $now);
            if ($actor === null || $device === null || ! $this->auth->attempt('device:'.$actor->device_id, $now) || ! $this->auth->attempt('employee:'.$actor->employee_id, $now)) {
                return false;
            }
            $row = DB::table('iam_employees')->where('id', $actor->employee_id)->first();
            if ($row === null || ! is_string($row->password_hash) || ! password_verify($password, $row->password_hash)
                || ! $this->auth->consumeTotp((int) $actor->employee_id, $oldCode, $now)) {
                return false;
            }
            if ($action === 'mfa') {
                DB::table('iam_totp_credentials')->where('employee_id', $row->id)->update(['encrypted_secret' => Crypt::encryptString(base64_encode($secret)), 'last_step' => $step]);
            } else {
                DB::table('iam_employees')->where('id', $row->id)->update(['password_hash' => password_hash($newPassword, PASSWORD_BCRYPT)]);
            }
            DB::table('iam_director_recovery_tokens')->where('employee_id', $row->id)->delete();
            DB::table('iam_employees')->where('id', $row->id)->increment('authorization_version');
            DB::table('iam_staff_sessions')->where('employee_id', $row->id)->whereNull('revoked_at')->update(['revoked_at' => $now]);
            DB::table('iam_security_events')->insert(['action' => 'staff.'.$action.'_changed', 'subject_employee_id' => $row->id, 'actor_employee_id' => $row->id, 'branch_id' => $device->branch_id, 'actor_kind' => 'employee', 'occurred_at' => $now]);

            return true;
        }, 3);
    }
}
