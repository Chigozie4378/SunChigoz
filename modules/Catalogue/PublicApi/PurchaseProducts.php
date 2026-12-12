<?php

declare(strict_types=1);

namespace Modules\Catalogue\PublicApi;

use stdClass;

/** Internal read contract for authorized purchase workflows. */
interface PurchaseProducts
{
    /** Exact SKU or barcode, active stock items only; reject ambiguous identifiers. Lock within caller transaction. */
    public function resolve(string $identifier): ?stdClass;

    /** @return list<array{sku: string, name: string, model: string, brand: string, unit: string}> */
    public function search(string $query): array;
}
