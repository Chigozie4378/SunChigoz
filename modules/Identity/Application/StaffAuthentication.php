<?php

declare(strict_types=1);

namespace Modules\Identity\Application;

use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\DB;
use Modules\Identity\Domain\ManagementPageStatus;
use Modules\Identity\Domain\StaffUsername;
use Modules\Identity\Domain\Totp;
use Modules\Identity\PublicApi\WorkspaceAccess;
use Modules\Organization\PublicApi\Branches;
use stdClass;

final readonly class StaffAuthentication
{
    public function __construct(private WorkspaceAccess $workspace, private Branches $branches) {}

    // All current authentication/approval writers serialize on the initialization row.
    // Later staff/device owner services must use the same lock order or replace it by a reviewed protocol.
    public function lock(): void
    {
        if (DB::transactionLevel() < 1 || DB::table('iam_initialization')->where('id', 1)->lockForUpdate()->first() === null) {
            throw new \LogicException('Identity transaction required.');
        }
    }

    public function device(string $fingerprint, int $now): ?stdClass
    {
        if (! preg_match('/^[a-f0-9]{64}$/D', $fingerprint)) {
            return null;
        }
        $row = DB::table('iam_devices as d')->join('iam_device_certificates as c', 'c.device_id', '=', 'd.id')
            ->where('c.sha256', $fingerprint)->where('d.status', 'approved')->where('c.status', 'active')
            ->where('c.valid_from', '<=', $now)->where('c.expires_at', '>', $now)
            ->first(['d.id as device_id', 'd.branch_id', 'd.name', 'c.id as certificate_id']);

        return $row !== null && $this->branches->isActive((int) $row->branch_id) ? $row : null;
    }

    // Persistent, fixed-window device/employee counters. All callers hold identity lock.
    public function attempt(string $scope, int $now): bool
    {
        $key = hash('sha256', $scope);
        $row = DB::table('iam_auth_limits')->where('scope_hash', $key)->first();
        if ($row === null || (int) $row->reset_at <= $now) {
            DB::table('iam_auth_limits')->updateOrInsert(['scope_hash' => $key], ['attempts' => 1, 'reset_at' => $now + 300]);

            return true;
        }
        if ((int) $row->attempts >= 5) {
            return false;
        }
        DB::table('iam_auth_limits')->where('scope_hash', $key)->increment('attempts');

        return true;
    }

    public function consumeTotp(int $employee, string $code, int $now): bool
    {
        if (DB::transactionLevel() < 1) {
            throw new \LogicException('MFA transaction required.');
        }
        $row = DB::table('iam_totp_credentials')->where('employee_id', $employee)->lockForUpdate()->first();
        if ($row === null) {
            return false;
        }
        $secret = base64_decode(Crypt::decryptString((string) $row->encrypted_secret), true);
        $step = is_string($secret) ? Totp::matchingStep($secret, $code, $now, $row->last_step === null ? null : (int) $row->last_step) : null;
        if ($step === null) {
            return false;
        }
        DB::table('iam_totp_credentials')->where('employee_id', $employee)->update(['last_step' => $step]);

        return true;
    }

    public function login(string $fingerprint, string $username, string $password, string $code, int $now): ?string
    {
        return DB::transaction(function () use ($fingerprint, $username, $password, $code, $now): ?string {
            $this->lock();
            $device = $this->device($fingerprint, $now);
            if ($device === null || ! $this->attempt('device:'.$device->device_id, $now)) {
                return null;
            }
            $normalized = StaffUsername::normalize($username);
            if ($normalized === null) {
                return null;
            }
            $employee = DB::table('iam_employees')->where('username', $normalized)->where('status', 'active')->first();
            if ($employee === null || ! $this->attempt('employee:'.$employee->id, $now)
                || ! is_string($employee->password_hash) || strlen($password) > 72 || str_contains($password, "\0")
                || ! password_verify($password, $employee->password_hash)
                || ! DB::table('iam_employee_branches')->where('employee_id', $employee->id)->where('branch_id', $device->branch_id)->exists()
                || ! $this->consumeTotp((int) $employee->id, $code, $now)) {
                return null;
            }
            $token = bin2hex(random_bytes(32));
            $hash = hash('sha256', $token);
            DB::table('iam_staff_sessions')->insert([
                'session_hash' => $hash, 'employee_id' => $employee->id, 'device_id' => $device->device_id,
                'certificate_id' => $device->certificate_id, 'authorization_version' => $employee->authorization_version,
                'authenticated_at' => $now, 'mfa_verified_at' => $now, 'last_seen_at' => $now,
            ]);
            if (! $this->workspace->allows($hash, $fingerprint, (int) $device->branch_id, $now)) {
                DB::table('iam_staff_sessions')->where('session_hash', $hash)->delete();

                return null;
            }
            DB::table('iam_security_events')->insert([
                'action' => 'staff.login', 'subject_employee_id' => $employee->id, 'branch_id' => $device->branch_id,
                'actor_kind' => 'employee', 'occurred_at' => $now,
            ]);

            // A valid login does not reset rate limits or the consumed TOTP counter.
            return $token;
        }, 3);
    }

    // Presentation precheck only: controllers and owner services still enforce live access.
    public function pageStatus(?string $fingerprint, string $token, int $now): ManagementPageStatus
    {
        if ($fingerprint === null || $this->device($fingerprint, $now) === null) {
            return ManagementPageStatus::DeviceDenied;
        }

        return $this->current($token, $fingerprint, $now) === null
            ? ManagementPageStatus::SignInRequired
            : ManagementPageStatus::Continue;
    }

    public function current(string $token, string $fingerprint, int $now): ?stdClass
    {
        if (! preg_match('/^[a-f0-9]{64}$/D', $token)) {
            return null;
        }
        $device = $this->device($fingerprint, $now);
        $hash = hash('sha256', $token);
        if ($device === null || ! $this->workspace->allows($hash, $fingerprint, (int) $device->branch_id, $now)) {
            return null;
        }

        return DB::table('iam_staff_sessions as s')->join('iam_employees as e', 'e.id', '=', 's.employee_id')
            ->where('s.session_hash', $hash)->first(['s.session_hash', 's.employee_id', 's.device_id', 's.certificate_id', 'e.role_code', 'e.name']);
    }

    public function touch(string $token, string $fingerprint, int $now): ?stdClass
    {
        return DB::transaction(function () use ($token, $fingerprint, $now): ?stdClass {
            $this->lock();
            $actor = $this->current($token, $fingerprint, $now);
            if ($actor !== null) {
                DB::table('iam_staff_sessions')->where('session_hash', $actor->session_hash)->whereNull('revoked_at')->update(['last_seen_at' => $now]);
            }

            return $actor;
        }, 3);
    }

    public function logout(string $token, string $fingerprint, int $now): void
    {
        DB::transaction(function () use ($token, $fingerprint, $now): void {
            $this->lock();
            $actor = $this->current($token, $fingerprint, $now);
            if ($actor !== null) {
                DB::table('iam_staff_sessions')->where('session_hash', $actor->session_hash)->update(['revoked_at' => $now]);
            }
        }, 3);
    }
}
