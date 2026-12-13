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

    public function listing(): array
    {
        return array_values(DB::table('org_branches')->where('active', true)->orderBy('name')->get(['id', 'code', 'name'])->all());
    }

    public function terminals(int $branchId): array
    {
        return array_values(DB::table('org_terminals')->where('branch_id', $branchId)->orderBy('code')->get(['id', 'code', 'name'])->all());
    }

    public function warehouses(int $branchId): array
    {
        return array_values(DB::table('org_warehouses')->where('branch_id', $branchId)->where('active', true)->orderBy('code')->get(['id', 'code', 'name'])->all());
    }

    public function terminalBelongs(int $terminalId, int $branchId): bool
    {
        return $this->isActive($branchId) && DB::table('org_terminals')->where('id', $terminalId)->where('branch_id', $branchId)->exists();
    }

    public function create(string $code, string $name, string $warehouse): ?int
    {
        if (DB::transactionLevel() < 1 || DB::table('org_branches')->where('code', $code)->exists()) {
            return null;
        }
        $id = (int) DB::table('org_branches')->insertGetId(['code' => $code, 'name' => $name, 'active' => true]);
        DB::table('org_warehouses')->insert(['branch_id' => $id, 'code' => 'DEFAULT', 'name' => $warehouse, 'active' => true]);

        return $id;
    }

    public function createTerminal(int $branchId, string $code, string $name): ?int
    {
        if (DB::transactionLevel() < 1 || ! $this->isActive($branchId)
            || DB::table('org_terminals')->where('branch_id', $branchId)->where('code', $code)->exists()) {
            return null;
        }

        return (int) DB::table('org_terminals')->insertGetId(['branch_id' => $branchId, 'code' => $code, 'name' => $name]);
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
