<?php

declare(strict_types=1);

namespace Modules\Organization\Application;

use Illuminate\Support\Facades\DB;
use LogicException;
use Modules\Organization\PublicApi\Branches;

final class DatabaseBranches implements Branches
{
    public function isActive(int $branchId): bool
    {
        return $branchId > 0 && DB::table('org_branches')->where('id', $branchId)->where('active', true)->exists();
    }

    public function name(int $branchId): ?string
    {
        $name = DB::table('org_branches')->where('id', $branchId)->value('name');

        return is_string($name) ? $name : null;
    }

    public function initialize(string $branchName, string $warehouseName): int
    {
        if (DB::transactionLevel() < 1 || DB::table('org_branches')->exists() || DB::table('org_warehouses')->exists()) {
            throw new LogicException('Initial organization setup unavailable.');
        }
        $branchId = (int) DB::table('org_branches')->insertGetId([
            'code' => 'MAIN', 'name' => $branchName, 'active' => true,
        ]);
        DB::table('org_warehouses')->insert([
            'branch_id' => $branchId, 'code' => 'DEFAULT', 'name' => $warehouseName, 'active' => true,
        ]);

        return $branchId;
    }
}
