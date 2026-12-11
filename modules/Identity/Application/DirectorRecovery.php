<?php

declare(strict_types=1);

namespace Modules\Identity\Application;

use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\DB;
use Modules\Identity\Domain\StaffUsername;
use Modules\Identity\Domain\Totp;

final readonly class DirectorRecovery
{
    public function __construct(private StaffAuthentication $auth) {}

    private function passwordValid(string $password): bool
    {
        return strlen($password) >= 14 && strlen($password) <= 72 && ! str_contains($password, "\0");
    }

    // A new offline recovery credential replaces any previous one; no plaintext storage.
    public function issue(string $token, string $fp, string $password, string $otp, int $now): ?string
    {
        if (! $this->passwordValid($password)) {
            return null;
        }

        return DB::transaction(function () use ($token, $fp, $password, $otp, $now): ?string {
            $this->auth->lock();
            $actor = $this->auth->current($token, $fp, $now);
            $device = $this->auth->device($fp, $now);
            if ($actor === null || $device === null || $actor->role_code !== 'director'
                || ! $this->auth->attempt('device:'.$actor->device_id, $now) || ! $this->auth->attempt('employee:'.$actor->employee_id, $now)) {
                return null;
            }
            $row = DB::table('iam_employees')->where('id', $actor->employee_id)->first();
            if ($row === null || ! is_string($row->password_hash) || ! password_verify($password, $row->password_hash)
                || ! $this->auth->consumeTotp((int) $row->id, $otp, $now)) {
                return null;
            }
            $recovery = bin2hex(random_bytes(32));
            DB::table('iam_director_recovery_tokens')->updateOrInsert(['employee_id' => $row->id], ['token_hash' => hash('sha256', $recovery), 'issued_at' => $now]);
            DB::table('iam_security_events')->insert(['action' => 'director.recovery_issued', 'subject_employee_id' => $row->id,
                'actor_employee_id' => $row->id, 'branch_id' => $device->branch_id, 'actor_kind' => 'director', 'occurred_at' => $now]);
            DB::table('iam_staff_sessions')->where('session_hash', $actor->session_hash)->update(['last_seen_at' => $now]);

            return $recovery;
        }, 3);
    }

    // This does not issue a session or grant any permission. All other controls remain mandatory.
    public function recover(string $fp, string $username, string $password, string $recovery, string $secret, string $otp, int $now): bool
    {
        $username = StaffUsername::normalize($username);
        if ($username === null || ! $this->passwordValid($password) || ! preg_match('/^[a-f0-9]{64}$/D', $recovery) || strlen($secret) !== 20) {
            return false;
        }

        return DB::transaction(function () use ($fp, $username, $password, $recovery, $secret, $otp, $now): bool {
            $this->auth->lock();
            $device = $this->auth->device($fp, $now);
            if ($device === null || ! $this->auth->attempt('device:'.$device->device_id, $now)) {
                return false;
            }
            $employee = DB::table('iam_employees')->where('username', $username)->where('role_code', 'director')->where('status', 'active')->first();
            if ($employee === null || ! $this->auth->attempt('employee:'.$employee->id, $now)
                || ! DB::table('iam_employee_branches')->where('employee_id', $employee->id)->where('branch_id', $device->branch_id)->exists()
                || ! is_string($employee->password_hash) || ! password_verify($password, $employee->password_hash)) {
                return false;
            }
            $row = DB::table('iam_director_recovery_tokens')->where('employee_id', $employee->id)->lockForUpdate()->first();
            $step = Totp::matchingStep($secret, $otp, $now, null);
            if ($row === null || ! hash_equals((string) $row->token_hash, hash('sha256', $recovery)) || $step === null
                || ! DB::table('iam_totp_credentials')->where('employee_id', $employee->id)->exists()) {
                return false;
            }
            DB::table('iam_totp_credentials')->where('employee_id', $employee->id)->update(['encrypted_secret' => Crypt::encryptString(base64_encode($secret)), 'last_step' => $step]);
            DB::table('iam_director_recovery_tokens')->where('employee_id', $employee->id)->delete();
            DB::table('iam_employees')->where('id', $employee->id)->increment('authorization_version');
            DB::table('iam_staff_sessions')->where('employee_id', $employee->id)->whereNull('revoked_at')->update(['revoked_at' => $now]);
            DB::table('iam_security_events')->insert(['action' => 'director.recovery_used', 'subject_employee_id' => $employee->id,
                'actor_employee_id' => $employee->id, 'branch_id' => $device->branch_id, 'actor_kind' => 'director', 'occurred_at' => $now]);

            return true;
        }, 3);
    }

    public function recoverPassword(string $fp, string $username, string $recovery, string $newPassword, string $otp, int $now): bool
    {
        $username = StaffUsername::normalize($username);
        if ($username === null || ! $this->passwordValid($newPassword) || ! preg_match('/^[a-f0-9]{64}$/D', $recovery)) {
            return false;
        }

        return DB::transaction(function () use ($fp, $username, $recovery, $newPassword, $otp, $now): bool {
            $this->auth->lock();
            $device = $this->auth->device($fp, $now);
            if ($device === null || ! $this->auth->attempt('device:'.$device->device_id, $now)) {
                return false;
            }
            $employee = DB::table('iam_employees')->where('username', $username)->where('role_code', 'director')->where('status', 'active')->first();
            if ($employee === null || ! $this->auth->attempt('employee:'.$employee->id, $now)
                || ! DB::table('iam_employee_branches')->where('employee_id', $employee->id)->where('branch_id', $device->branch_id)->exists()
                || ! is_string($employee->password_hash) || password_verify($newPassword, $employee->password_hash)) {
                return false;
            }
            $row = DB::table('iam_director_recovery_tokens')->where('employee_id', $employee->id)->lockForUpdate()->first();
            if ($row === null || ! hash_equals((string) $row->token_hash, hash('sha256', $recovery))
                || ! $this->auth->consumeTotp((int) $employee->id, $otp, $now)) {
                return false;
            }
            DB::table('iam_employees')->where('id', $employee->id)->update(['password_hash' => password_hash($newPassword, PASSWORD_BCRYPT), 'authorization_version' => (int) $employee->authorization_version + 1]);
            DB::table('iam_director_recovery_tokens')->where('employee_id', $employee->id)->delete();
            DB::table('iam_staff_sessions')->where('employee_id', $employee->id)->whereNull('revoked_at')->update(['revoked_at' => $now]);
            DB::table('iam_security_events')->insert(['action' => 'director.password_recovered', 'subject_employee_id' => $employee->id,
                'actor_employee_id' => $employee->id, 'branch_id' => $device->branch_id, 'actor_kind' => 'director', 'occurred_at' => $now]);

            return true;
        }, 3);
    }
}
