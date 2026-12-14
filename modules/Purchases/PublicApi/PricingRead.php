<?php

declare(strict_types=1);

namespace Modules\Purchases\PublicApi;

/** Internal read projection. Callers own authorization and customer eligibility. Not a sales price resolver. */
interface PricingRead
{
    /** @return array{version: int, bulk: string, wholesale: string, retail: string, effective_at: int}|null */
    public function central(int $productId, int $asOf): ?array;

    public function pendingReviews(int $branchId): int;
}
