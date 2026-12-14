<?php

declare(strict_types=1);

namespace Modules\Identity\Application;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Modules\Identity\Http\VerifiedDevice;
use Modules\Identity\PublicApi\PurchaseAccess;
use stdClass;

final readonly class DatabasePurchaseAccess implements PurchaseAccess
{
    public function __construct(private StaffAuthentication $auth) {}

    public function fingerprint(Request $request): ?string
    {
        return VerifiedDevice::fingerprint($request);
    }

    public function authorize(string $token, string $fingerprint, int $now, bool $write = false): ?stdClass
    {
        $this->auth->lock();
        $actor = $this->auth->current($token, $fingerprint, $now);
        $device = $this->auth->device($fingerprint, $now);
        if ($actor === null || $device === null || $actor->role_code !== 'director') {
            return null;
        }
        $branch = (int) $device->branch_id;
        $permissions = $write ? [self::READ, self::WRITE] : [self::READ];
        foreach ($permissions as $permission) {
            $denies = DB::table('iam_employee_permissions')->where('employee_id', $actor->employee_id)->where('permission_code', $permission)->where('effect', 'deny');
            if (! $write) {
                $denies->where('branch_id', $branch);
            }
            if (! DB::table('iam_role_permissions')->where('role_code', 'director')->where('permission_code', $permission)->exists() || $denies->exists()) {
                return null;
            }
        }
        DB::table('iam_staff_sessions')->where('session_hash', $actor->session_hash)->whereNull('revoked_at')->update(['last_seen_at' => $now]);
        $actor->branch_id = $branch;

        return $actor;
    }

    public function authorizePricing(string $token, string $fingerprint, int $now, bool $write = false): ?stdClass
    {
        $this->auth->lock();
        $actor = $this->auth->current($token, $fingerprint, $now);
        $device = $this->auth->device($fingerprint, $now);
        if ($actor === null || $device === null) {
            return null;
        }
        if ($actor->role_code === 'director') {
            return $this->authorize($token, $fingerprint, $now, $write);
        }
        $branch = (int) $device->branch_id;
        if ($actor->role_code !== 'manager' || ! DB::table('iam_employee_permissions')->where('employee_id', $actor->employee_id)->where('branch_id', $branch)->where('permission_code', 'pricing.propose')->where('effect', 'allow')->exists()) {
            return null;
        }
        DB::table('iam_staff_sessions')->where('session_hash', $actor->session_hash)->whereNull('revoked_at')->update(['last_seen_at' => $now]);
        $actor->branch_id = $branch;

        return $actor;
    }

    public function approvePricing(string $token, string $fingerprint, int $now, string $code): bool
    {
        $actor = $this->authorize($token, $fingerprint, $now, true);

        return $actor !== null && $this->auth->attempt('device:'.$actor->device_id, $now)
            && $this->auth->attempt('employee:'.$actor->employee_id, $now)
            && $this->auth->consumeTotp((int) $actor->employee_id, $code, $now);
    }
}
