<?php

declare(strict_types=1);

namespace Modules\Catalogue\PublicApi;

use stdClass;

/** Internal Catalogue owner contract for authorized purchase workflows. */
interface PurchaseProducts
{
    /** Exact SKU or barcode, active stock items only; reject ambiguous identifiers. Lock within caller transaction. */
    public function resolve(string $identifier): ?stdClass;

    /** @return list<array{sku: string, name: string, model: string, brand: string, unit: string}> */
    public function search(string $query): array;

    /** @return array{categories: list<stdClass>, brands: list<stdClass>, units: list<stdClass>}|null */
    public function creationOptions(string $token, string $fp, int $now): ?array;

    /** @param array<string, mixed> $data
     * @return array{message: string, sku: ?string}|null
     */
    public function create(string $token, string $fp, int $now, array $data): ?array;
}
