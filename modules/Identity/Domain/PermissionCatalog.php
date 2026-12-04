<?php

declare(strict_types=1);

namespace Modules\Identity\Domain;

final class PermissionCatalog
{
    public const WORKSPACE = 'management.access';

    // Protected actions are registered but not executable in this slice.
    // Exact-action fresh MFA and owner-service authorization are still required.
    public const PROTECTED = [
        'staff.create', 'staff.edit', 'staff.block', 'roles.assign',
        'roles.permissions.update', 'devices.approve', 'devices.revoke', 'branches.manage',
    ];

    public static function workspaceGranted(bool $roleGrant, ?string $exception): bool
    {
        return match ($exception) {
            'deny' => false,
            'allow' => true,
            null => $roleGrant,
            default => false,
        };
    }
}
