<?php

declare(strict_types=1);

namespace Modules\Organization\PublicApi;

interface Branches
{
    public function isActive(int $branchId): bool;

    public function name(int $branchId): ?string;

    /** @return list<\stdClass> */
    public function listing(): array;

    /** @return list<\stdClass> */
    public function terminals(int $branchId): array;

    /** @return list<\stdClass> */
    public function warehouses(int $branchId): array;

    public function terminalBelongs(int $terminalId, int $branchId): bool;

    /** Owner write inside authorized caller's transaction. */
    public function create(string $code, string $name, string $warehouse): ?int;

    public function createTerminal(int $branchId, string $code, string $name): ?int;

    /** Initial setup only, inside the caller's transaction. Returns the new branch ID. */
    public function initialize(string $branchName, string $warehouseName): int;
}
