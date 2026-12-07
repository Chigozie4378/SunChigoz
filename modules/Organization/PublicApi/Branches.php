<?php

declare(strict_types=1);

namespace Modules\Organization\PublicApi;

interface Branches
{
    public function isActive(int $branchId): bool;

    public function name(int $branchId): ?string;

    /** Initial setup only, inside the caller's transaction. Returns the new branch ID. */
    public function initialize(string $branchName, string $warehouseName): int;
}
