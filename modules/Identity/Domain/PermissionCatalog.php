<?php

declare(strict_types=1);

namespace Modules\Identity\Domain;

final class PermissionCatalog
{
    public const WORKSPACE = 'management.access';

    // Protected actions require explicit grants, fresh MFA and owner-service authorization.
    public const PROTECTED = [
        'staff.create', 'staff.edit', 'staff.block', 'roles.assign',
        'roles.permissions.update', 'devices.approve', 'devices.revoke', 'branches.manage',
        'catalogue.read', 'catalogue.manage', 'purchases.read', 'purchases.manage', 'pricing.propose',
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
