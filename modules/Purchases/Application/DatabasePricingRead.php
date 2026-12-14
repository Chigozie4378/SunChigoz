<?php

declare(strict_types=1);

namespace Modules\Purchases\Application;

use Illuminate\Support\Facades\DB;
use Modules\Purchases\PublicApi\PricingRead;

final class DatabasePricingRead implements PricingRead
{
    public function central(int $productId, int $asOf): ?array
    {
        $row = DB::table('pur_price_publications as p')->join('pur_price_proposals as q', 'q.id', '=', 'p.proposal_id')->where('p.product_id', $productId)->where('p.effective_at', '<=', $asOf)->orderByDesc('p.effective_at')->orderByDesc('p.id')->first(['q.version', 'q.bulk', 'q.wholesale', 'q.retail', 'p.effective_at']);

        return $row === null ? null : ['version' => (int) $row->version, 'bulk' => (string) $row->bulk, 'wholesale' => (string) $row->wholesale, 'retail' => (string) $row->retail, 'effective_at' => (int) $row->effective_at];
    }

    public function pendingReviews(int $branchId): int
    {
        return DB::table('pur_cost_reviews as r')->join('pur_cost_lines as l', 'l.id', '=', 'r.cost_line_id')->join('pur_cost_versions as v', 'v.id', '=', 'l.cost_version_id')->join('pur_groups as g', 'g.id', '=', 'v.group_id')->where('g.branch_id', $branchId)->whereNull('r.reviewed_at')->count();
    }
}
