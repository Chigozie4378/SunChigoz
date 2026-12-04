<?php

declare(strict_types=1);

namespace Modules\Identity\Application;

use Illuminate\Support\Facades\DB;
use Modules\Identity\Domain\PermissionCatalog;
use Modules\Identity\Domain\Role;
use Modules\Identity\Domain\SessionWindow;
use Modules\Identity\PublicApi\WorkspaceAccess;
use Modules\Organization\PublicApi\Branches;

final readonly class DatabaseWorkspaceAccess implements WorkspaceAccess
{
    public function __construct(private Branches $branches, private SessionWindow $window) {}

    public function allows(string $sessionHash, string $verifiedCertificateSha256, int $branchId, int $now): bool
    {
        if (! preg_match('/^[a-f0-9]{64}$/D', $sessionHash) || ! preg_match('/^[a-f0-9]{64}$/D', $verifiedCertificateSha256)
            || ! $this->branches->isActive($branchId)) {
            return false;
        }
        // Live registry read: no cached role, device status or browser branch claim.
        $row = DB::table('iam_staff_sessions as s')
            ->join('iam_employees as e', 'e.id', '=', 's.employee_id')
            ->join('iam_devices as d', 'd.id', '=', 's.device_id')
            ->join('iam_device_certificates as c', function ($join): void {
                $join->on('c.id', '=', 's.certificate_id')->on('c.device_id', '=', 'd.id');
            })
            ->join('iam_employee_branches as b', 'b.employee_id', '=', 'e.id')
            ->where('s.session_hash', $sessionHash)
            ->where('c.sha256', $verifiedCertificateSha256)
            ->where('b.branch_id', $branchId)->where('d.branch_id', $branchId)
            ->where('e.status', 'active')->where('d.status', 'approved')->where('c.status', 'active')
            ->where('c.valid_from', '<=', $now)->where('c.expires_at', '>', $now)
            ->whereNull('s.revoked_at')->whereNotNull('s.mfa_verified_at')
            ->whereColumn('s.authorization_version', 'e.authorization_version')
            ->first(['e.id as employee_id', 'e.role_code', 's.authenticated_at', 's.mfa_verified_at', 's.last_seen_at']);
        if ($row === null || Role::tryFrom((string) $row->role_code) === null
            || ! $this->window->valid((int) $row->authenticated_at, (int) $row->mfa_verified_at, (int) $row->last_seen_at, $now)) {
            return false;
        }
        $roleGrant = DB::table('iam_role_permissions')->where('role_code', $row->role_code)
            ->where('permission_code', PermissionCatalog::WORKSPACE)->exists();
        $exception = DB::table('iam_employee_permissions')->where('employee_id', $row->employee_id)
            ->where('branch_id', $branchId)->where('permission_code', PermissionCatalog::WORKSPACE)->value('effect');

        return PermissionCatalog::workspaceGranted($roleGrant, $exception === null ? null : (string) $exception);
    }
}
