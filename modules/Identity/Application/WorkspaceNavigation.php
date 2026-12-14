<?php

declare(strict_types=1);

namespace Modules\Identity\Application;

use Illuminate\Support\Facades\DB;
use Modules\Organization\PublicApi\Branches;
use stdClass;

/** Read-only presentation; every destination retains its independent owner-service checks. */
final readonly class WorkspaceNavigation
{
    public function __construct(private StaffAuthentication $auth, private Branches $branches) {}

    /** @return array{branch: string, branch_id: int, links: list<array{id: string, label: string, href: string, group: string}>}|null */
    public function build(stdClass $actor, string $fingerprint, int $now): ?array
    {
        $device = $this->auth->device($fingerprint, $now);
        if ($device === null) {
            return null;
        }
        $branch = (int) $device->branch_id;
        $links = [
            ['id' => 'overview', 'label' => 'Overview', 'href' => '/management/workspace', 'group' => 'Workspace'],
        ];
        if ($actor->role_code === 'director') {
            $grants = DB::table('iam_role_permissions')->where('role_code', 'director')->pluck('permission_code')->all();
            $denies = DB::table('iam_employee_permissions')->where('employee_id', $actor->employee_id)->where('branch_id', $branch)->where('effect', 'deny')->pluck('permission_code')->all();
            $allowed = static fn (string $permission): bool => in_array($permission, $grants, true) && ! in_array($permission, $denies, true);
            if ($allowed('catalogue.read')) {
                $links[] = ['id' => 'catalogue', 'label' => 'Product catalogue', 'href' => '/management/catalogue', 'group' => 'Business'];
                $links[] = ['id' => 'gallery', 'label' => 'Media gallery', 'href' => '/management/gallery', 'group' => 'Business'];
            }
            if ($allowed('purchases.read')) {
                $links[] = ['id' => 'purchases', 'label' => 'Purchases & suppliers', 'href' => '/management/purchases', 'group' => 'Business'];
                $links[] = ['id' => 'pricing', 'label' => 'Purchase account & pricing', 'href' => '/management/purchases/pricing', 'group' => 'Business'];
            }
            if ($allowed('staff.create')) {
                $links[] = ['id' => 'staff', 'label' => 'Employees', 'href' => '/management/staff', 'group' => 'Administration'];
            }
            if ($allowed('roles.assign') || $allowed('roles.permissions.update')) {
                $links[] = ['id' => 'access', 'label' => 'Roles and permissions', 'href' => '/management/access', 'group' => 'Administration'];
            }
            if ($allowed('branches.manage')) {
                $links[] = ['id' => 'branches', 'label' => 'Branches and terminals', 'href' => '/management/branches', 'group' => 'Administration'];
            }
            $links[] = ['id' => 'devices', 'label' => 'Authorized computers', 'href' => '/management/devices', 'group' => 'Administration'];
        }
        if ($actor->role_code === 'manager' && DB::table('iam_employee_permissions')->where('employee_id', $actor->employee_id)->where('branch_id', $branch)->where('permission_code', 'pricing.propose')->where('effect', 'allow')->exists()) {
            $links[] = ['id' => 'pricing', 'label' => 'Purchase account & pricing', 'href' => '/management/purchases/pricing', 'group' => 'Business'];
        }
        $links[] = ['id' => 'account', 'label' => 'Account security', 'href' => '/management/account', 'group' => 'Personal'];
        $links[] = ['id' => 'sessions', 'label' => 'My sessions', 'href' => '/management/sessions', 'group' => 'Personal'];

        return ['branch' => $this->branches->name($branch) ?? 'Current branch', 'branch_id' => $branch, 'links' => $links];
    }
}
