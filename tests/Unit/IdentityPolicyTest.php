<?php

declare(strict_types=1);

namespace Tests\Unit;

use Modules\Identity\Domain\PermissionCatalog;
use Modules\Identity\Domain\Role;
use Modules\Identity\Domain\SessionWindow;
use PHPUnit\Framework\TestCase;

final class IdentityPolicyTest extends TestCase
{
    public function test_session_limits_are_exact_and_fail_closed(): void
    {
        $policy = new SessionWindow;
        self::assertTrue($policy->valid(1000, 1001, 28999, 29799));
        self::assertFalse($policy->valid(1000, 1001, 28999, 29800));
        self::assertTrue($policy->valid(1000, 1001, 1001, 1900));
        self::assertFalse($policy->valid(1000, 1001, 1001, 1901));
        self::assertFalse($policy->valid(1000, 0, 1001, 1002));
        self::assertFalse($policy->valid(1000, 1001, 1003, 1002));
        self::assertFalse($policy->valid(1000, 1002, 1001, 1003));
        self::assertFalse($policy->valid(0, 1, 2, 3));
    }

    public function test_role_and_workspace_policy(): void
    {
        self::assertSame(['director', 'manager', 'digiter', 'staff', 'cashier', 'accountant'], array_column(Role::cases(), 'value'));
        self::assertFalse(PermissionCatalog::workspaceGranted(false, null));
        self::assertTrue(PermissionCatalog::workspaceGranted(true, null));
        self::assertFalse(PermissionCatalog::workspaceGranted(true, 'deny'));
        self::assertTrue(PermissionCatalog::workspaceGranted(false, 'allow'));
        self::assertFalse(PermissionCatalog::workspaceGranted(true, 'unknown'));
        self::assertNotContains(PermissionCatalog::WORKSPACE, PermissionCatalog::PROTECTED);
    }
}
