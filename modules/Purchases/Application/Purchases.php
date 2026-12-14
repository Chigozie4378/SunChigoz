<?php

declare(strict_types=1);

namespace Modules\Purchases\Application;

use Illuminate\Support\Facades\DB;
use InvalidArgumentException;
use Modules\Catalogue\PublicApi\PurchaseProducts;
use Modules\Identity\PublicApi\PurchaseAccess;
use Modules\Organization\PublicApi\Branches;
use Modules\Purchases\Domain\LandedCostPreview;
use Modules\Purchases\Domain\PurchaseInput;
use Modules\Purchases\Domain\ReceivingInput;
use stdClass;

final readonly class Purchases
{
    public function __construct(private PurchaseAccess $access, private PurchaseProducts $products, private Branches $branches) {}

    /** @return array<string, mixed>|null */
    public function listing(string $token, string $fp, int $now, string $draft = '', string $supplierFilter = '', string $groupFilter = ''): ?array
    {
        return DB::transaction(function () use ($token, $fp, $now, $draft, $supplierFilter, $groupFilter): ?array {
            $actor = $this->access->authorize($token, $fp, $now);
            if ($actor === null) {
                return null;
            }
            $query = DB::table('pur_drafts')->where('branch_id', $actor->branch_id);
            if ($supplierFilter !== '') {
                $query->whereIn('supplier_id', DB::table('pur_suppliers')->select('id')->where('public_id', $supplierFilter));
            }
            if ($groupFilter !== '') {
                $query->whereIn('group_id', DB::table('pur_groups')->select('id')->where('branch_id', $actor->branch_id)->where('public_id', $groupFilter));
            }
            $selected = $draft === '' ? null : (clone $query)->where('public_id', $draft)->first();
            $lines = $selected === null ? collect() : DB::table('pur_draft_lines')->where('draft_id', $selected->id)->orderBy('line_no')->get();

            try {
                $subtotal = PurchaseInput::total($lines->map(fn ($line) => (string) $line->billed_amount)->all());
                $grandTotal = $selected === null ? null : PurchaseInput::grandTotal($subtotal, (string) $selected->discount_amount, (string) $selected->tax_amount);
            } catch (InvalidArgumentException) {
                $subtotal = null; // Historical draft may predate aggregate range validation.
                $grandTotal = null;
            }

            $activeGroup = $groupFilter === '' ? null : DB::table('pur_groups')->where('branch_id', $actor->branch_id)->where('public_id', $groupFilter)->first();
            $expenses = $activeGroup === null ? collect() : DB::table('pur_group_expenses')->where('group_id', $activeGroup->id)->orderBy('id')->get();
            try {
                $expenseTotal = PurchaseInput::total($expenses->map(static fn ($expense): string => (string) $expense->amount)->all());
            } catch (InvalidArgumentException) {
                $expenseTotal = null;
            }

            $receiving = $selected === null ? null : DB::table('pur_receivings')->where('draft_id', $selected->id)->first();

            return [
                'receiving' => $receiving,
                'receivingLines' => $receiving === null ? collect() : DB::table('pur_receiving_lines')->where('receiving_id', $receiving->id)->get()->keyBy('draft_line_id'),
                'activeGroup' => $activeGroup,
                'expenses' => $expenses,
                'expenseTotal' => $expenseTotal,
                'landedPreview' => $activeGroup === null ? null : $this->landedPreview($activeGroup, $expenseTotal),
                'costVersions' => $activeGroup === null ? collect() : DB::table('pur_cost_versions')->where('group_id', $activeGroup->id)->orderByDesc('group_version')->get(),
                'expenseKey' => bin2hex(random_bytes(16)),
                'receiptReview' => $selected === null ? null : DB::table('pur_receipt_reviews')->where('draft_id', $selected->id)->first(),
                'suppliers' => DB::table('pur_suppliers')->orderBy('name')->get(),
                'groups' => DB::table('pur_groups')->where('branch_id', $actor->branch_id)->orderByDesc('id')->get(),
                'groupCounts' => DB::table('pur_drafts')->where('branch_id', $actor->branch_id)->whereNotNull('group_id')->select('group_id')->selectRaw('COUNT(*) AS receipt_count')->groupBy('group_id')->pluck('receipt_count', 'group_id'),
                'warehouses' => $this->branches->warehouses((int) $actor->branch_id),
                'groupKey' => bin2hex(random_bytes(16)),
                'productCreation' => $this->access->authorize($token, $fp, $now, true) === null ? null : $this->products->creationOptions($token, $fp, $now),
                'grandTotal' => $grandTotal,
                'drafts' => (clone $query)->orderByDesc('id')->paginate(25)->appends(['draft' => $draft, 'supplier_filter' => $supplierFilter, 'group_filter' => $groupFilter]),
                'selected' => $selected,
                'lines' => $lines,
                'subtotal' => $subtotal,
                'supplierFilter' => $supplierFilter,
                'groupFilter' => $groupFilter,
                'requestKey' => bin2hex(random_bytes(16)),
            ];
        }, 3);
    }

    /** @return array{error: string, rows: list<array<string, string>>, net: string, landed: string, version: string} */
    private function landedPreview(stdClass $group, ?string $expenses): array
    {
        $result = ['error' => '', 'rows' => [], 'net' => '0.00', 'landed' => '0.00', 'version' => (string) $group->version];
        try {
            if ($group->status !== 'finalized' || $expenses === null) {
                throw new InvalidArgumentException('Finalize the folder and review its expense totals before costing.');
            }
            $receipts = DB::table('pur_drafts')->where('group_id', $group->id)->where('branch_id', $group->branch_id)->where('status', '<>', 'cancelled')->orderBy('id')->limit(101)->get();
            if ($receipts->count() > 100) {
                throw new InvalidArgumentException('This preview supports up to 100 receipts per folder. No records were changed.');
            }
            if ($receipts->isEmpty()) {
                throw new InvalidArgumentException('No active invoices to allocate.');
            }
            $rows = [];
            foreach ($receipts as $receipt) {
                if ($receipt->status !== 'verified' || PurchaseInput::money((string) $receipt->tax_amount) !== '0.00') {
                    throw new InvalidArgumentException('Resolve supplier errors and explicit tax treatment before calculating this folder.');
                }
                $review = DB::table('pur_receipt_reviews')->where('draft_id', $receipt->id)->first();
                $receiving = DB::table('pur_receivings')->where('draft_id', $receipt->id)->first();
                if ($review === null || $review->outcome !== 'verified' || $receiving === null || (string) $receiving->warehouse_id !== (string) $group->warehouse_id) {
                    throw new InvalidArgumentException('Verified invoice and matching warehouse receiving are required.');
                }
                $lines = DB::table('pur_draft_lines')->where('draft_id', $receipt->id)->orderBy('line_no')->get();
                if (count($rows) + $lines->count() > 2000) {
                    throw new InvalidArgumentException('This preview supports up to 2,000 lines per folder. No records were changed.');
                }
                $received = DB::table('pur_receiving_lines')->where('receiving_id', $receiving->id)->get()->keyBy('draft_line_id');
                $amounts = $lines->map(static fn ($line): string => (string) $line->billed_amount)->all();
                $subtotal = PurchaseInput::total($amounts);
                $net = PurchaseInput::grandTotal($subtotal, (string) $receipt->discount_amount, '0.00');
                if ($lines->isEmpty() || $net !== (string) $review->physical_total || $net !== (string) $review->calculated_total) {
                    throw new InvalidArgumentException('Invoice totals require reconciliation.');
                }
                $discounts = LandedCostPreview::allocate((string) $receipt->discount_amount, $amounts);
                foreach ($lines as $i => $line) {
                    $actual = $received->get($line->id);
                    if ($actual === null || (string) $actual->damaged_qty !== '0.000000' || (string) $actual->missing_qty !== '0.000000' || (string) $actual->accepted_base_qty !== (string) $line->base_qty) {
                        throw new InvalidArgumentException('Resolve damaged or missing goods before calculating landed cost.');
                    }
                    $rows[] = ['draft_line_id' => (string) $line->id, 'product_id' => (string) $line->product_id, 'supplier_id' => (string) $receipt->supplier_id, 'receipt_id' => (string) $receipt->id, 'receipt_version' => (string) $receipt->version, 'invoice_date' => (string) $receipt->invoice_date, 'billed_amount' => (string) $line->billed_amount, 'discount_share' => $discounts[$i], 'receiving_id' => (string) $receiving->id, 'billed_qty' => (string) $line->billed_qty, 'purchase_factor' => (string) $line->purchase_factor, 'quote_base' => LandedCostPreview::baseQuote((string) $line->unit_cost, (string) $line->purchase_factor), 'supplier' => (string) $receipt->supplier_name, 'reference' => (string) ($receipt->reference ?? $receipt->public_id), 'product' => (string) $line->product_name, 'sku' => (string) $line->sku, 'purchase_price' => (string) $line->unit_cost, 'purchase_unit' => (string) $line->unit_code, 'base_qty' => (string) $actual->accepted_base_qty, 'net' => PurchaseInput::grandTotal((string) $line->billed_amount, $discounts[$i], '0.00')];
                }
            }
            $weights = array_column($rows, 'net');
            $shares = LandedCostPreview::allocate($expenses, $weights);
            foreach ($rows as $i => &$row) {
                $row['expense'] = $shares[$i];
                $row['landed'] = PurchaseInput::total([$row['net'], $shares[$i]]);
                $row['base_cost'] = LandedCostPreview::unitCost($row['landed'], $row['base_qty']);
            }
            unset($row);
            $result['net'] = PurchaseInput::total($weights);
            $result['landed'] = PurchaseInput::total([$result['net'], $expenses]);
            $result['rows'] = $rows;
        } catch (InvalidArgumentException $e) {
            $result['error'] = $e->getMessage();
        }

        return $result;
    }

    /** @param array<string, mixed> $data */
    public function saveCostVersion(string $token, string $fp, int $now, string $publicId, array $data): ?string
    {
        return DB::transaction(function () use ($token, $fp, $now, $publicId, $data): ?string {
            $actor = $this->access->authorize($token, $fp, $now, true);
            if ($actor === null) {
                return null;
            }
            $group = DB::table('pur_groups')->where('branch_id', $actor->branch_id)->where('public_id', $publicId)->lockForUpdate()->first();
            if ($group === null || $group->status !== 'finalized' || (string) $group->version !== ($data['version'] ?? null)) {
                return 'Folder changed or is not finalized. Reload before saving costs.';
            }
            if (DB::table('pur_cost_versions')->where('group_id', $group->id)->where('group_version', $group->version)->exists()) {
                return 'This folder version already has an immutable cost record.';
            }
            if (($data['confirm'] ?? null) !== 'yes') {
                return 'Confirm expense eligibility and review of the cost basis.';
            }
            try {
                $reason = PurchaseInput::text($data['reason'] ?? null, 240);
                $expenses = DB::table('pur_group_expenses')->where('group_id', $group->id)->orderBy('id')->get();
                $total = PurchaseInput::total($expenses->map(static fn ($expense): string => (string) $expense->amount)->all());
                $preview = $this->landedPreview($group, $total);
                if ($preview['error'] !== '') {
                    return $preview['error'];
                }
            } catch (InvalidArgumentException $e) {
                return $e->getMessage();
            }
            $version = DB::table('pur_cost_versions')->insertGetId(['group_id' => $group->id, 'group_version' => $group->version, 'method' => 'net-value-v1', 'net_amount' => $preview['net'], 'expense_amount' => $total, 'landed_amount' => $preview['landed'], 'expense_inputs' => json_encode($expenses->all(), JSON_THROW_ON_ERROR), 'reason' => $reason, 'approved_by' => $actor->employee_id, 'approved_at' => $now]);
            foreach ($preview['rows'] as $row) {
                // Compare a receipt only on first recognition, excluding this folder (reallocation is not a new supplier quote).
                $seen = DB::table('pur_cost_lines')->where('draft_line_id', $row['draft_line_id'])->exists();
                $previous = $seen ? null : DB::table('pur_cost_lines as l')->join('pur_cost_versions as v', 'v.id', '=', 'l.cost_version_id')->join('pur_groups as g', 'g.id', '=', 'v.group_id')->where('g.branch_id', $actor->branch_id)->where('g.id', '<>', $group->id)->where('l.product_id', $row['product_id'])->where('l.supplier_id', $row['supplier_id'])->whereIn('l.id', DB::table('pur_cost_lines')->selectRaw('MIN(id)')->where('product_id', $row['product_id'])->where('supplier_id', $row['supplier_id'])->groupBy('draft_line_id'))->orderByDesc('l.id')->first(['l.id', 'l.quote_base']);
                $line = DB::table('pur_cost_lines')->insertGetId(['public_id' => bin2hex(random_bytes(16)), 'cost_version_id' => $version, 'draft_line_id' => $row['draft_line_id'], 'product_id' => $row['product_id'], 'supplier_id' => $row['supplier_id'], 'quote_base' => $row['quote_base'], 'net_amount' => $row['net'], 'expense_amount' => $row['expense'], 'landed_amount' => $row['landed'], 'base_cost' => $row['base_cost'], 'inputs' => json_encode($row, JSON_THROW_ON_ERROR)]);
                if ($previous !== null) {
                    $change = LandedCostPreview::compareUnit($row['quote_base'], (string) $previous->quote_base);
                    if ($change !== 0) {
                        DB::table('pur_cost_reviews')->insert(['public_id' => bin2hex(random_bytes(16)), 'cost_line_id' => $line, 'previous_line_id' => $previous->id, 'direction' => $change > 0 ? 'increase' : 'decrease']);
                    }
                }
            }
            $this->audit($actor, 'cost_version', (int) $version, 'approve', null, ['group_id' => $group->id, 'group_version' => $group->version, 'landed' => $preview['landed'], 'reason' => $reason, 'posting' => false], $now);

            return '';
        }, 3);
    }

    /** @return array<string, mixed>|null */
    public function pricingAccount(string $token, string $fp, int $now): ?array
    {
        return DB::transaction(function () use ($token, $fp, $now): ?array {
            $actor = $this->access->authorizePricing($token, $fp, $now);
            if ($actor === null) {
                return null;
            }
            $lines = DB::table('pur_cost_lines as l')->join('pur_cost_versions as v', 'v.id', '=', 'l.cost_version_id')->join('pur_groups as g', 'g.id', '=', 'v.group_id')->where('g.branch_id', $actor->branch_id)->orderByDesc('l.id')->select('l.*', 'g.public_id as folder', 'g.vehicle', 'g.status as folder_status', 'g.version as current_version', 'v.group_version', 'v.approved_at')->paginate(25);
            $productIds = $lines->getCollection()->pluck('product_id')->unique()->all();
            $latest = DB::table('pur_price_proposals')->whereIn('product_id', $productIds)->selectRaw('MAX(id) AS id')->groupBy('product_id');
            $prices = DB::table('pur_price_proposals')->whereIn('id', $latest)->get()->keyBy('product_id');
            $reviewQuery = DB::table('pur_cost_reviews as r')->join('pur_cost_lines as l', 'l.id', '=', 'r.cost_line_id')->join('pur_cost_lines as old', 'old.id', '=', 'r.previous_line_id')->join('pur_cost_versions as v', 'v.id', '=', 'l.cost_version_id')->join('pur_groups as g', 'g.id', '=', 'v.group_id')->where('g.branch_id', $actor->branch_id)->whereNull('r.reviewed_at');
            $reviewCount = (clone $reviewQuery)->count();
            $increases = (clone $reviewQuery)->where('r.direction', 'increase')->count();
            $published = DB::table('pur_price_publications as p')->join('pur_price_proposals as q', 'q.id', '=', 'p.proposal_id')->whereIn('p.id', DB::table('pur_price_publications')->whereIn('product_id', $productIds)->where('effective_at', '<=', $now)->selectRaw('MAX(id)')->groupBy('product_id'))->get(['p.*', 'q.version', 'q.bulk', 'q.wholesale', 'q.retail'])->keyBy('product_id');
            $reviews = $reviewQuery->orderBy('r.id')->limit(50)->get(['r.*', 'l.inputs', 'l.quote_base', 'l.base_cost', 'old.quote_base as previous_quote', 'old.base_cost as previous_cost', 'g.public_id as folder']);

            return ['costLines' => $lines, 'prices' => $prices, 'reviewCount' => $reviewCount, 'reviews' => $reviews, 'canWrite' => $this->access->authorizePricing($token, $fp, $now, true) !== null, 'canApprove' => $this->access->authorize($token, $fp, $now, true) !== null, 'published' => $published, 'increases' => $increases, 'decreases' => $reviewCount - $increases];
        }, 3);
    }

    /** @param array<string, mixed> $data */
    public function acknowledgeCost(string $token, string $fp, int $now, string $id, array $data): ?string
    {
        return DB::transaction(function () use ($token, $fp, $now, $id, $data): ?string {
            $actor = $this->access->authorize($token, $fp, $now, true);
            if ($actor === null) {
                return null;
            }
            $review = DB::table('pur_cost_reviews as r')->join('pur_cost_lines as l', 'l.id', '=', 'r.cost_line_id')->join('pur_cost_versions as v', 'v.id', '=', 'l.cost_version_id')->join('pur_groups as g', 'g.id', '=', 'v.group_id')->where('g.branch_id', $actor->branch_id)->where('r.public_id', $id)->lockForUpdate()->first(['r.*']);
            if ($review === null || $review->reviewed_at !== null) {
                return 'Review unavailable or already acknowledged.';
            }
            try {
                $reason = PurchaseInput::text($data['reason'] ?? null, 240);
            } catch (InvalidArgumentException $e) {
                return $e->getMessage();
            }
            DB::table('pur_cost_reviews')->where('id', $review->id)->update(['reviewed_by' => $actor->employee_id, 'reviewed_at' => $now, 'reason' => $reason]);
            $this->audit($actor, 'cost_review', (int) $review->id, 'acknowledge', null, ['reason' => $reason, 'repriced' => false], $now);

            return '';
        }, 3);
    }

    /** @param array<string, mixed> $data */
    public function proposePrices(string $token, string $fp, int $now, string $id, array $data): ?string
    {
        return DB::transaction(function () use ($token, $fp, $now, $id, $data): ?string {
            $actor = $this->access->authorizePricing($token, $fp, $now, true);
            if ($actor === null) {
                return null;
            }
            $line = DB::table('pur_cost_lines as l')->join('pur_cost_versions as v', 'v.id', '=', 'l.cost_version_id')->join('pur_groups as g', 'g.id', '=', 'v.group_id')->where('g.branch_id', $actor->branch_id)->where('g.status', 'finalized')->whereColumn('g.version', 'v.group_version')->where('l.public_id', $id)->lockForUpdate()->first(['l.*']);
            if ($line === null) {
                return 'Choose a cost record from a current finalized folder version.';
            }
            $source = DB::table('pur_draft_lines')->where('id', $line->draft_line_id)->first();
            $product = $source === null ? null : $this->products->resolve((string) $source->sku);
            if ($product === null || (string) $product->id !== (string) $line->product_id) {
                return 'Catalogue identity changed or the product is inactive. Review before pricing.';
            }
            $old = DB::table('pur_price_proposals')->where('product_id', $line->product_id)->orderByDesc('version')->lockForUpdate()->first();
            if ((string) ($old->version ?? 0) !== ($data['version'] ?? null) || ($data['confirm'] ?? null) !== 'yes') {
                return 'Price proposal changed or was not confirmed. Reload and review.';
            }
            try {
                $reason = PurchaseInput::text($data['reason'] ?? null, 240);
                $values = [];
                // Conservative provisional floor: highest cost of this product in the selected allocation.
                $floor = (string) DB::table('pur_cost_lines')->where('cost_version_id', $line->cost_version_id)->where('product_id', $line->product_id)->max('base_cost');
                foreach (['bulk', 'wholesale', 'retail'] as $tier) {
                    $raw = PurchaseInput::text($data[$tier] ?? null, 20);
                    $price = PurchaseInput::money($raw);
                    // Six-place unit price range; no silently rounded below-cost proposal.
                    if ($price === '0.00' || LandedCostPreview::compareUnit($price, $floor) < 0) {
                        throw new InvalidArgumentException('Every proposed tier must be positive and at least the selected allocation cost.');
                    }
                    $values[$tier] = $price;
                }
            } catch (InvalidArgumentException $e) {
                return $e->getMessage();
            }
            $revision = DB::table('pur_price_proposals')->insertGetId($values + ['product_id' => $line->product_id, 'cost_line_id' => $line->id, 'version' => (int) ($old->version ?? 0) + 1, 'reason' => $reason, 'created_by' => $actor->employee_id, 'created_at' => $now]);
            $this->audit($actor, 'price_proposal', (int) $revision, 'propose', $old === null ? null : (array) $old, $values + ['reason' => $reason, 'cost_line_id' => $line->id, 'published' => false], $now);

            return '';
        }, 3);
    }

    /** @param array<string, mixed> $data */
    public function publishPrices(string $token, string $fp, int $now, string $id, array $data): ?string
    {
        return DB::transaction(function () use ($token, $fp, $now, $id, $data): ?string {
            $actor = $this->access->authorize($token, $fp, $now, true);
            if ($actor === null) {
                return null;
            }
            $line = DB::table('pur_cost_lines as l')->join('pur_cost_versions as v', 'v.id', '=', 'l.cost_version_id')->join('pur_groups as g', 'g.id', '=', 'v.group_id')->where('g.branch_id', $actor->branch_id)->where('g.status', 'finalized')->whereColumn('g.version', 'v.group_version')->where('l.public_id', $id)->lockForUpdate()->first(['l.*']);
            if ($line === null) {
                return 'Cost basis is no longer current. Prepare a new proposal.';
            }
            $source = DB::table('pur_draft_lines')->where('id', $line->draft_line_id)->first();
            $product = $source === null ? null : $this->products->resolve((string) $source->sku);
            if ($product === null || (string) $product->id !== (string) $line->product_id) {
                return 'Catalogue identity changed or the product is inactive.';
            }
            $proposal = DB::table('pur_price_proposals')->where('product_id', $line->product_id)->orderByDesc('version')->lockForUpdate()->first();
            if ($proposal === null || (string) $proposal->cost_line_id !== (string) $line->id || (string) $proposal->version !== ($data['version'] ?? null) || ($data['confirm'] ?? null) !== 'yes') {
                return 'Proposal changed or was not confirmed. Reload and review.';
            }
            if (DB::table('pur_price_publications')->where('proposal_id', $proposal->id)->exists()) {
                return 'This proposal is already published.';
            }
            try {
                $reason = PurchaseInput::text($data['reason'] ?? null, 240);
                // Global central price: conservative maximum of current finalized allocations, not stock valuation.
                $floor = (string) DB::table('pur_cost_lines as l')->join('pur_cost_versions as v', 'v.id', '=', 'l.cost_version_id')->join('pur_groups as g', 'g.id', '=', 'v.group_id')->where('l.product_id', $line->product_id)->where('g.status', 'finalized')->whereColumn('g.version', 'v.group_version')->max('l.base_cost');
                if ($floor === '') {
                    return 'No current cost basis available.';
                }
                foreach (['bulk', 'wholesale', 'retail'] as $tier) {
                    if (LandedCostPreview::compareUnit((string) $proposal->{$tier}, $floor) < 0) {
                        return 'A proposed tier is below the current allocation cost floor. Prepare a new proposal.';
                    }
                }
            } catch (InvalidArgumentException $e) {
                return $e->getMessage();
            }
            $previous = DB::table('pur_price_publications')->where('product_id', $line->product_id)->orderByDesc('id')->first();
            if ($previous !== null && (int) $previous->effective_at > $now) {
                return 'Server time precedes the last publication. Review clock before publishing.';
            }
            $code = $data['code'] ?? null;
            if (! is_string($code) || ! preg_match('/^[0-9]{6}$/D', $code) || ! $this->access->approvePricing($token, $fp, $now, $code)) {
                return 'Fresh Director authenticator code required. No price published.';
            }
            $publication = DB::table('pur_price_publications')->insertGetId(['proposal_id' => $proposal->id, 'product_id' => $line->product_id, 'cost_floor' => $floor, 'approved_by' => $actor->employee_id, 'effective_at' => $now, 'reason' => $reason]);
            $this->audit($actor, 'price_publication', (int) $publication, 'publish', $previous === null ? null : (array) $previous, ['proposal_id' => $proposal->id, 'bulk' => $proposal->bulk, 'wholesale' => $proposal->wholesale, 'retail' => $proposal->retail, 'cost_floor' => $floor, 'reason' => $reason, 'effective_at' => $now], $now);

            return '';
        }, 3);
    }

    /** @return list<array{sku: string, name: string, model: string, brand: string, unit: string}>|null */
    public function search(string $token, string $fp, int $now, string $query): ?array
    {
        return DB::transaction(fn (): ?array => $this->access->authorize($token, $fp, $now) === null ? null : $this->products->search($query), 3);
    }

    /** @param array<string, mixed> $data */
    public function supplier(string $token, string $fp, int $now, array $data, string $id = ''): ?string
    {
        return DB::transaction(function () use ($token, $fp, $now, $data, $id): ?string {
            $actor = $this->access->authorize($token, $fp, $now, true);
            if ($actor === null) {
                return null;
            }
            try {
                $name = PurchaseInput::text($data['name'] ?? null, 160);
                $email = PurchaseInput::text($data['email'] ?? null, 254, true);
                if ($email !== '' && filter_var($email, FILTER_VALIDATE_EMAIL) === false) {
                    throw new InvalidArgumentException('Enter a valid email or leave it blank.');
                }
                $values = ['name' => $name, 'name_key' => hash('sha256', mb_strtolower($name)), 'phone' => PurchaseInput::text($data['phone'] ?? null, 40, true), 'email' => $email, 'address' => PurchaseInput::text($data['address'] ?? null, 240, true)];
            } catch (InvalidArgumentException $e) {
                return $e->getMessage();
            }
            $existing = $id === '' ? null : DB::table('pur_suppliers')->where('public_id', $id)->lockForUpdate()->first();
            if ($id !== '' && ($existing === null || (string) $existing->version !== ($data['version'] ?? null))) {
                return 'Supplier changed or is unavailable. Refresh and try again.';
            }
            $duplicate = DB::table('pur_suppliers')->where('name_key', $values['name_key']);
            if ($existing !== null) {
                $duplicate->where('id', '<>', $existing->id);
            }
            if ($duplicate->exists()) {
                return 'A supplier with this name already exists.';
            }
            if ($existing === null) {
                $supplierId = DB::table('pur_suppliers')->insertGetId($values + ['public_id' => bin2hex(random_bytes(16)), 'version' => 1]);
                $this->audit($actor, 'supplier', $supplierId, 'create', null, $values, $now);
            } else {
                DB::table('pur_suppliers')->where('id', $existing->id)->update($values + ['version' => (int) $existing->version + 1]);
                $this->audit($actor, 'supplier', (int) $existing->id, 'edit', (array) $existing, $values, $now);
            }

            return '';
        }, 3);
    }

    /** @param array<string, mixed> $data
     * @return array{message: string, sku: ?string, name?: string, model?: string, brand?: string}|null
     */
    public function createProduct(string $token, string $fp, int $now, array $data): ?array
    {
        return DB::transaction(fn (): ?array => $this->access->authorize($token, $fp, $now, true) === null ? null : $this->products->create($token, $fp, $now, $data), 3);
    }

    /** @param array<string, mixed> $data */
    public function group(string $token, string $fp, int $now, array $data): ?string
    {
        return DB::transaction(function () use ($token, $fp, $now, $data): ?string {
            $actor = $this->access->authorize($token, $fp, $now, true);
            if ($actor === null) {
                return null;
            }
            try {
                $vehicle = PurchaseInput::text($data['vehicle'] ?? null, 120);
                $date = PurchaseInput::date($data['arrival_date'] ?? null);
                $warehouse = PurchaseInput::text($data['warehouse'] ?? null, 20);
                $key = PurchaseInput::text($data['request_key'] ?? null, 32);
                if (! preg_match('/^[a-f0-9]{32}$/D', $key) || ! in_array($warehouse, array_map(static fn ($row): string => (string) $row->id, $this->branches->warehouses((int) $actor->branch_id)), true)) {
                    throw new InvalidArgumentException('Invalid request or receiving warehouse.');
                }
                $values = ['vehicle' => $vehicle, 'arrival_date' => $date, 'warehouse_id' => $warehouse];
                $digest = hash('sha256', json_encode($values, JSON_THROW_ON_ERROR));
                $prior = DB::table('pur_groups')->where('branch_id', $actor->branch_id)->where('request_key', $key)->first();
                if ($prior !== null) {
                    return $prior->request_digest === $digest ? '' : 'This group request was already used with different data.';
                }
            } catch (InvalidArgumentException $e) {
                return $e->getMessage();
            }
            $id = DB::table('pur_groups')->insertGetId($values + ['public_id' => bin2hex(random_bytes(16)), 'branch_id' => $actor->branch_id, 'request_key' => $key, 'request_digest' => $digest, 'created_by' => $actor->employee_id, 'created_at' => $now]);
            $this->audit($actor, 'purchase_group', $id, 'create', null, $values, $now);

            return '';
        }, 3);
    }

    /** @param array<string, mixed> $data */
    public function expense(string $token, string $fp, int $now, string $groupPublicId, array $data): ?string
    {
        return DB::transaction(function () use ($token, $fp, $now, $groupPublicId, $data): ?string {
            $actor = $this->access->authorize($token, $fp, $now, true);
            if ($actor === null) {
                return null;
            }
            $group = DB::table('pur_groups')->where('branch_id', $actor->branch_id)->where('public_id', $groupPublicId)->lockForUpdate()->first();
            if ($group === null || $group->status === 'finalized') {
                return 'Purchase folder is unavailable or finalized.';
            }
            try {
                $kind = PurchaseInput::text($data['kind'] ?? null, 20);
                $description = PurchaseInput::text($data['description'] ?? null, 240);
                $amount = PurchaseInput::money($data['amount'] ?? null);
                $key = PurchaseInput::text($data['request_key'] ?? null, 32);
                if (! in_array($kind, ['transport', 'other'], true) || $amount === '0.00' || ! preg_match('/^[a-f0-9]{32}$/D', $key)) {
                    throw new InvalidArgumentException('Select an expense type, enter a positive amount and reload if the request expired.');
                }
                $values = ['kind' => $kind, 'description' => $description, 'amount' => $amount];
                $digest = hash('sha256', json_encode($values, JSON_THROW_ON_ERROR));
                $prior = DB::table('pur_group_expenses')->where('group_id', $group->id)->where('request_key', $key)->first();
                if ($prior !== null) {
                    return $prior->request_digest === $digest ? '' : 'This expense request has different data. Reload and review.';
                }
                $amounts = DB::table('pur_group_expenses')->where('group_id', $group->id)->pluck('amount')->map(static fn ($value): string => (string) $value)->all();
                PurchaseInput::total([...$amounts, $amount]);
            } catch (InvalidArgumentException $e) {
                return $e->getMessage();
            }
            $id = DB::table('pur_group_expenses')->insertGetId($values + ['group_id' => $group->id, 'request_key' => $key, 'request_digest' => $digest, 'created_by' => $actor->employee_id, 'created_at' => $now]);
            $this->audit($actor, 'purchase_expense', $id, 'create', null, $values + ['group_id' => $group->id], $now);

            return '';
        }, 3);
    }

    /** @param array<string, mixed> $data */
    public function reviewReceipt(string $token, string $fp, int $now, string $publicId, array $data): ?string
    {
        return DB::transaction(function () use ($token, $fp, $now, $publicId, $data): ?string {
            $actor = $this->access->authorize($token, $fp, $now, true);
            if ($actor === null) {
                return null;
            }
            $draft = DB::table('pur_drafts')->where('branch_id', $actor->branch_id)->where('public_id', $publicId)->lockForUpdate()->first();
            if ($draft === null || $draft->status !== 'draft' || (string) $draft->version !== ($data['version'] ?? null)) {
                return 'Receipt changed or is already locked. Reload and review.';
            }
            if ($draft->group_id !== null) {
                $folder = DB::table('pur_groups')->where('branch_id', $actor->branch_id)->where('id', $draft->group_id)->lockForUpdate()->first();
                if ($folder === null || $folder->status === 'finalized') {
                    return 'Purchase folder is locked or unavailable.';
                }
            }
            try {
                $physical = PurchaseInput::money(PurchaseInput::text($data['physical_total'] ?? null, 20));
                $amounts = DB::table('pur_draft_lines')->where('draft_id', $draft->id)->pluck('billed_amount')->map(static fn ($value): string => (string) $value)->all();
                $calculated = PurchaseInput::grandTotal(PurchaseInput::total($amounts), (string) $draft->discount_amount, (string) $draft->tax_amount);
                $mismatch = $physical !== $calculated;
                $reason = PurchaseInput::text($data['reason'] ?? null, 240, true);
                if ($mismatch && (($data['supplier_error'] ?? '') !== 'yes' || $reason === '')) {
                    return 'Physical total differs from the calculated total (₦'.$calculated.'). Cross-check the items, quantities and prices. Confirm supplier error with a reason only after review.';
                }
                if (($data['confirm'] ?? '') !== 'yes') {
                    return 'Confirm that the receipt has been cross-checked and should be locked.';
                }
            } catch (InvalidArgumentException $e) {
                return $e->getMessage();
            }
            $status = $mismatch ? 'supplier_error' : 'verified';
            $values = ['calculated_total' => $calculated, 'physical_total' => $physical, 'outcome' => $status, 'reason' => $reason === '' ? null : $reason, 'reviewed_by' => $actor->employee_id, 'reviewed_at' => $now];
            DB::table('pur_receipt_reviews')->insert($values + ['draft_id' => $draft->id]);
            DB::table('pur_drafts')->where('id', $draft->id)->update(['status' => $status, 'version' => (int) $draft->version + 1]);
            $this->audit($actor, 'purchase_draft', (int) $draft->id, 'verify', (array) $draft, $values + ['status' => $status], $now);

            return '';
        }, 3);
    }

    /** @param array<string, mixed> $data */
    public function cancel(string $token, string $fp, int $now, string $publicId, array $data): ?string
    {
        return DB::transaction(function () use ($token, $fp, $now, $publicId, $data): ?string {
            $actor = $this->access->authorize($token, $fp, $now, true);
            if ($actor === null) {
                return null;
            }
            $draft = DB::table('pur_drafts')->where('branch_id', $actor->branch_id)->where('public_id', $publicId)->lockForUpdate()->first();
            if ($draft === null || $draft->status !== 'draft' || (string) $draft->version !== ($data['version'] ?? null)) {
                return 'Draft changed or cannot be cancelled. Reload and review.';
            }
            if ($draft->group_id !== null) {
                $folder = DB::table('pur_groups')->where('branch_id', $actor->branch_id)->where('id', $draft->group_id)->lockForUpdate()->first();
                if ($folder === null || $folder->status === 'finalized') {
                    return 'Purchase folder is locked or unavailable.';
                }
            }
            try {
                $reason = PurchaseInput::text($data['reason'] ?? null, 240);
            } catch (InvalidArgumentException $e) {
                return $e->getMessage();
            }
            $values = ['status' => 'cancelled', 'version' => (int) $draft->version + 1];
            DB::table('pur_drafts')->where('id', $draft->id)->update($values);
            $this->audit($actor, 'purchase_draft', (int) $draft->id, 'cancel', (array) $draft, $values + ['reason' => $reason], $now);

            return '';
        }, 3);
    }

    /** @param array<string, mixed> $data */
    public function draft(string $token, string $fp, int $now, array $data, string $publicId = ''): ?string
    {
        return DB::transaction(function () use ($token, $fp, $now, $data, $publicId): ?string {
            $actor = $this->access->authorize($token, $fp, $now, true);
            if ($actor === null) {
                return null;
            }
            try {
                $supplierId = PurchaseInput::text($data['supplier'] ?? null, 32);
                $reference = PurchaseInput::text($data['reference'] ?? null, 100, true);
                $reference = $reference === '' ? null : $reference;
                $date = PurchaseInput::date($data['invoice_date'] ?? null, true);
                $discount = PurchaseInput::money($data['discount_amount'] ?? null);
                $tax = PurchaseInput::money($data['tax_amount'] ?? null);
                $groupKey = PurchaseInput::text($data['group'] ?? null, 32, true);
                $old = $publicId === '' ? null : DB::table('pur_drafts')->where('branch_id', $actor->branch_id)->where('public_id', $publicId)->lockForUpdate()->first();
                if ($publicId !== '' && ($old === null || $old->status !== 'draft' || (string) $old->version !== ($data['version'] ?? null))) {
                    throw new InvalidArgumentException('Draft changed or cannot be edited. Reload and review.');
                }
                $key = PurchaseInput::text($data['request_key'] ?? null, 32);
                if (! preg_match('/^[a-f0-9]{32}$/D', $key)) {
                    throw new InvalidArgumentException('Invalid draft request. Reload the purchase page.');
                }
                if (array_key_exists('row_count', $data)) {
                    PurchaseInput::checkRowCount($data['rows'] ?? null, $data['row_count']);
                }
                $rows = PurchaseInput::rows($data['rows'] ?? null, $data['identity_hints'] ?? null);
                $legacyDigest = hash('sha256', json_encode([$supplierId, $reference, $rows], JSON_THROW_ON_ERROR));
                $digest = hash('sha256', json_encode([$supplierId, $reference, $rows, $date, $discount, $tax, $groupKey], JSON_THROW_ON_ERROR));
                $prior = DB::table('pur_drafts')->where('branch_id', $actor->branch_id)->where('request_key', $key)->first();
                if ($old === null && $prior !== null) {
                    $legacy = $date === null && $discount === '0.00' && $tax === '0.00' && $groupKey === '';
                    if ($prior->status !== 'draft' || (int) $prior->version !== 1) {
                        return 'This request belongs to a changed or cancelled draft. Review history; no new draft was created.';
                    }

                    return ($prior->request_digest === $digest || ($legacy && $prior->request_digest === $legacyDigest)) ? '' : 'This draft request was already used with different data. Reload the purchase page.';
                }
                $group = $groupKey === '' ? null : DB::table('pur_groups')->where('branch_id', $actor->branch_id)->where('public_id', $groupKey)->lockForUpdate()->first();
                if ($groupKey !== '' && ($group === null || $group->status === 'finalized')) {
                    throw new InvalidArgumentException('Select an open or reopened group in the current branch.');
                }
                if ($old !== null && $old->group_id !== null) {
                    $previousGroup = DB::table('pur_groups')->where('id', $old->group_id)->lockForUpdate()->first();
                    if ($previousGroup === null || $previousGroup->status === 'finalized') {
                        throw new InvalidArgumentException('The original purchase folder is locked.');
                    }
                }
                $supplier = DB::table('pur_suppliers')->where('public_id', $supplierId)->lockForUpdate()->first();
                if ($supplier === null) {
                    throw new InvalidArgumentException('Select an existing supplier.');
                }
                $duplicate = DB::table('pur_drafts')->where('branch_id', $actor->branch_id)->where('supplier_id', $supplier->id)->where('reference', $reference);
                if ($old !== null) {
                    $duplicate->where('id', '<>', $old->id);
                }
                if ($reference !== null && $duplicate->exists()) {
                    throw new InvalidArgumentException('This supplier invoice reference already has a draft in this branch. Review draft history.');
                }
                $lines = [];
                $seen = [];
                foreach ($rows as $row) {
                    $product = ($row['by_name'] ?? false)
                        ? $this->products->resolveIdentity($row['identifier'], $row['model'] ?? '', $row['brand'] ?? '')
                        : $this->products->resolve($row['identifier']);
                    if ($product === null) {
                        throw new InvalidArgumentException('Unknown, ambiguous or inactive product. Choose an exact SKU, enter an exact name/model/manufacturer, or use More details to create it.');
                    }
                    if (isset($row['selected_name']) && $row['selected_name'] !== (string) $product->name) {
                        throw new InvalidArgumentException('The selected product name has changed. Search and select it again.');
                    }
                    if (isset($seen[$product->id])) {
                        throw new InvalidArgumentException('Combine duplicate product lines in this draft grid.');
                    }
                    $seen[$product->id] = true;
                    $factor = PurchaseInput::decimal((string) $product->purchase_factor);
                    $lines[] = ['product_id' => $product->id, 'product_public_id' => $product->public_id, 'sku' => $product->sku, 'product_name' => $product->name, 'unit_code' => $product->unit_code, 'purchase_factor' => $factor, 'billed_qty' => $row['quantity'], 'base_qty' => PurchaseInput::baseQuantity($row['quantity'], $factor, (bool) $product->divisible), 'unit_cost' => $row['cost'], 'billed_amount' => PurchaseInput::amount($row['quantity'], $row['cost'])];
                }
                $subtotal = PurchaseInput::total(array_column($lines, 'billed_amount'));
                PurchaseInput::grandTotal($subtotal, $discount, $tax);
            } catch (InvalidArgumentException $e) {
                return $e->getMessage();
            }
            $values = ['supplier_id' => $supplier->id, 'supplier_name' => $supplier->name, 'reference' => $reference, 'group_id' => $group?->id, 'invoice_date' => $date, 'discount_amount' => $discount, 'tax_amount' => $tax];
            $before = null;
            if ($old === null) {
                $id = DB::table('pur_drafts')->insertGetId($values + ['public_id' => bin2hex(random_bytes(16)), 'branch_id' => $actor->branch_id, 'request_key' => $key, 'request_digest' => $digest, 'created_by' => $actor->employee_id, 'created_at' => $now]);
            } else {
                $id = (int) $old->id;
                $before = ['header' => (array) $old, 'lines' => DB::table('pur_draft_lines')->where('draft_id', $id)->orderBy('line_no')->get()->all()];
                DB::table('pur_drafts')->where('id', $id)->update($values + ['version' => (int) $old->version + 1]);
                DB::table('pur_draft_lines')->where('draft_id', $id)->delete();
            }
            foreach ($lines as $index => $line) {
                DB::table('pur_draft_lines')->insert($line + ['draft_id' => $id, 'line_no' => $index + 1]);
            }
            $this->audit($actor, 'purchase_draft', $id, $old === null ? 'create' : 'edit', $before, ['header' => $values + ['version' => $old === null ? 1 : (int) $old->version + 1], 'lines' => $lines], $now);

            return '';
        }, 3);
    }

    /** @param array<string, mixed> $data */
    public function receive(string $token, string $fp, int $now, string $publicId, array $data): ?string
    {
        return DB::transaction(function () use ($token, $fp, $now, $publicId, $data): ?string {
            $actor = $this->access->authorize($token, $fp, $now, true);
            if ($actor === null) {
                return null;
            }
            $draft = DB::table('pur_drafts')->where('branch_id', $actor->branch_id)->where('public_id', $publicId)->lockForUpdate()->first();
            if ($draft === null || ! in_array($draft->status, ['verified', 'supplier_error'], true) || (string) $draft->version !== ($data['version'] ?? null)) {
                return 'Verify the physical invoice first, or reload a changed receipt.';
            }
            if (DB::table('pur_receivings')->where('draft_id', $draft->id)->exists()) {
                return 'Physical receiving is already recorded. No duplicate was created.';
            }
            $group = $draft->group_id === null ? null : DB::table('pur_groups')->where('branch_id', $actor->branch_id)->where('id', $draft->group_id)->lockForUpdate()->first();
            if ($draft->group_id !== null && ($group === null || $group->status === 'finalized')) {
                return 'The purchase folder is locked or unavailable.';
            }
            try {
                if (($data['confirm'] ?? '') !== 'yes') {
                    throw new InvalidArgumentException('Confirm that all quantities have been physically checked.');
                }
                $warehouse = $group === null ? PurchaseInput::text($data['warehouse'] ?? null, 20) : (string) $group->warehouse_id;
                if (! in_array($warehouse, array_map(static fn ($row): string => (string) $row->id, $this->branches->warehouses((int) $actor->branch_id)), true)) {
                    throw new InvalidArgumentException('Select a receiving warehouse in the current branch.');
                }
                $lines = DB::table('pur_draft_lines')->where('draft_id', $draft->id)->orderBy('line_no')->get();
                $input = $data['lines'] ?? null;
                if (! is_array($input) || $lines->isEmpty() || count($input) !== $lines->count()) {
                    throw new InvalidArgumentException('Incomplete receiving form. No quantities saved.');
                }
                $values = [];
                foreach ($lines as $line) {
                    $row = $input[$line->id] ?? null;
                    if (! is_array($row)) {
                        throw new InvalidArgumentException('Missing receiving line. No quantities saved.');
                    }
                    $product = $this->products->resolve((string) $line->sku);
                    if ($product === null || (int) $product->id !== (int) $line->product_id) {
                        throw new InvalidArgumentException('The original stock product is unavailable. Review its Catalogue identity before receiving.');
                    }
                    $values[] = ReceivingInput::line($row + ['reason' => $data['reason'] ?? null], (string) $line->billed_qty, (string) $line->purchase_factor, (bool) $product->divisible) + ['draft_line_id' => $line->id];
                }
            } catch (InvalidArgumentException $e) {
                return $e->getMessage();
            }
            $header = ['draft_id' => $draft->id, 'warehouse_id' => $warehouse, 'received_by' => $actor->employee_id, 'received_at' => $now];
            $id = DB::table('pur_receivings')->insertGetId($header);
            foreach ($values as $line) {
                DB::table('pur_receiving_lines')->insert($line + ['receiving_id' => $id]);
            }
            DB::table('pur_drafts')->where('id', $draft->id)->update(['version' => (int) $draft->version + 1]);
            $this->audit($actor, 'purchase_receiving', $id, 'receive', null, ['header' => $header, 'lines' => $values], $now);

            return '';
        }, 3);
    }

    /** @param array<string, mixed> $data */
    public function transitionGroup(string $token, string $fp, int $now, string $publicId, string $action, array $data): ?string
    {
        return DB::transaction(function () use ($token, $fp, $now, $publicId, $action, $data): ?string {
            $actor = $this->access->authorize($token, $fp, $now, true);
            if ($actor === null) {
                return null;
            }
            $group = DB::table('pur_groups')->where('branch_id', $actor->branch_id)->where('public_id', $publicId)->lockForUpdate()->first();
            if ($group === null || (string) $group->version !== ($data['version'] ?? null)) {
                return 'Purchase folder changed. Reload and review.';
            }
            if (($data['confirm'] ?? '') !== 'yes') {
                return 'Confirm the requested folder operation.';
            }
            try {
                $reason = PurchaseInput::text($data['reason'] ?? null, 240, $action !== 'reopen');
                if ($action === 'reopen' && $group->status === 'finalized') {
                    $status = 'reopened';
                    $snapshot = [];
                } elseif ($action === 'finalize' && in_array($group->status, ['open', 'reopened'], true)) {
                    $receipts = DB::table('pur_drafts')->where('group_id', $group->id)->where('status', '<>', 'cancelled')->orderBy('id')->lockForUpdate()->get();
                    if ($receipts->isEmpty()) {
                        throw new InvalidArgumentException('A folder needs at least one non-cancelled receipt.');
                    }
                    $snapshot = [];
                    foreach ($receipts as $receipt) {
                        $review = DB::table('pur_receipt_reviews')->where('draft_id', $receipt->id)->first();
                        $received = DB::table('pur_receivings')->where('draft_id', $receipt->id)->first();
                        if (! in_array($receipt->status, ['verified', 'supplier_error'], true) || $review === null || $received === null) {
                            throw new InvalidArgumentException('Verify and receive every non-cancelled invoice before finalizing.');
                        }
                        $snapshot[] = ['draft_id' => $receipt->id, 'version' => $receipt->version, 'review_id' => $review->id, 'receiving_id' => $received->id];
                    }
                    $status = 'finalized';
                } else {
                    throw new InvalidArgumentException('This folder operation is not permitted.');
                }
                $expenses = DB::table('pur_group_expenses')->where('group_id', $group->id)->orderBy('id')->get();
                $total = PurchaseInput::total($expenses->map(static fn ($expense): string => (string) $expense->amount)->all());
            } catch (InvalidArgumentException $e) {
                return $e->getMessage();
            }
            $values = ['status' => $status, 'version' => (int) $group->version + 1];
            DB::table('pur_groups')->where('id', $group->id)->update($values);
            $this->audit($actor, 'purchase_group', (int) $group->id, $action, (array) $group, $values + ['reason' => $reason, 'receipts' => $snapshot, 'expense_ids' => $expenses->pluck('id')->all(), 'expense_total' => $total, 'posting' => false], $now);

            return '';
        }, 3);
    }

    /**
     * @param  array<string, mixed>|null  $before
     * @param  array<string, mixed>  $after
     */
    private function audit(stdClass $actor, string $entity, int $id, string $action, ?array $before, array $after, int $now): void
    {
        DB::table('pur_events')->insert(['actor_id' => $actor->employee_id, 'branch_id' => $actor->branch_id, 'entity_type' => $entity, 'entity_id' => $id, 'action' => $action, 'before_state' => $before === null ? null : json_encode($before, JSON_THROW_ON_ERROR), 'after_state' => json_encode($after, JSON_THROW_ON_ERROR), 'occurred_at' => $now]);
    }
}
