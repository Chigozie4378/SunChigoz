<?php

declare(strict_types=1);

namespace Modules\Purchases\Application;

use Illuminate\Support\Facades\DB;
use InvalidArgumentException;
use Modules\Catalogue\PublicApi\PurchaseProducts;
use Modules\Identity\PublicApi\PurchaseAccess;
use Modules\Organization\PublicApi\Branches;
use Modules\Purchases\Domain\PurchaseInput;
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

            return [
                'suppliers' => DB::table('pur_suppliers')->orderBy('name')->get(),
                'groups' => DB::table('pur_groups')->where('branch_id', $actor->branch_id)->orderByDesc('id')->get(),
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
     * @return array{message: string, sku: ?string}|null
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
                $rows = PurchaseInput::rows($data['rows'] ?? null);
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
                if ($groupKey !== '' && $group === null) {
                    throw new InvalidArgumentException('Select a group in the current branch.');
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
                    $product = $this->products->resolve($row['identifier']);
                    if ($product === null) {
                        throw new InvalidArgumentException('Unknown, ambiguous or inactive stock product. Choose its exact SKU.');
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

    /**
     * @param  array<string, mixed>|null  $before
     * @param  array<string, mixed>  $after
     */
    private function audit(stdClass $actor, string $entity, int $id, string $action, ?array $before, array $after, int $now): void
    {
        DB::table('pur_events')->insert(['actor_id' => $actor->employee_id, 'branch_id' => $actor->branch_id, 'entity_type' => $entity, 'entity_id' => $id, 'action' => $action, 'before_state' => $before === null ? null : json_encode($before, JSON_THROW_ON_ERROR), 'after_state' => json_encode($after, JSON_THROW_ON_ERROR), 'occurred_at' => $now]);
    }
}
