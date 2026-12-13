<?php

declare(strict_types=1);

namespace Modules\Purchases\Application;

use Illuminate\Support\Facades\DB;
use InvalidArgumentException;
use Modules\Catalogue\PublicApi\PurchaseProducts;
use Modules\Identity\PublicApi\PurchaseAccess;
use Modules\Purchases\Domain\PurchaseInput;
use stdClass;

final readonly class Purchases
{
    public function __construct(private PurchaseAccess $access, private PurchaseProducts $products) {}

    /** @return array<string, mixed>|null */
    public function listing(string $token, string $fp, int $now, string $draft = '', string $supplierFilter = ''): ?array
    {
        return DB::transaction(function () use ($token, $fp, $now, $draft, $supplierFilter): ?array {
            $actor = $this->access->authorize($token, $fp, $now);
            if ($actor === null) {
                return null;
            }
            $query = DB::table('pur_drafts')->where('branch_id', $actor->branch_id);
            if ($supplierFilter !== '') {
                $query->whereIn('supplier_id', DB::table('pur_suppliers')->select('id')->where('public_id', $supplierFilter));
            }
            $selected = $draft === '' ? null : (clone $query)->where('public_id', $draft)->first();
            $lines = $selected === null ? collect() : DB::table('pur_draft_lines')->where('draft_id', $selected->id)->orderBy('line_no')->get();

            try {
                $subtotal = PurchaseInput::total($lines->map(fn ($line) => (string) $line->billed_amount)->all());
            } catch (InvalidArgumentException) {
                $subtotal = null; // Historical draft may predate aggregate range validation.
            }

            return [
                'suppliers' => DB::table('pur_suppliers')->orderBy('name')->get(),
                'drafts' => (clone $query)->orderByDesc('id')->paginate(25)->appends(['draft' => $draft, 'supplier_filter' => $supplierFilter]),
                'selected' => $selected,
                'lines' => $lines,
                'subtotal' => $subtotal,
                'supplierFilter' => $supplierFilter,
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

    /** @param array<string, mixed> $data */
    public function draft(string $token, string $fp, int $now, array $data): ?string
    {
        return DB::transaction(function () use ($token, $fp, $now, $data): ?string {
            $actor = $this->access->authorize($token, $fp, $now, true);
            if ($actor === null) {
                return null;
            }
            try {
                $supplierId = PurchaseInput::text($data['supplier'] ?? null, 32);
                $reference = PurchaseInput::text($data['reference'] ?? null, 100);
                $key = PurchaseInput::text($data['request_key'] ?? null, 32);
                if (! preg_match('/^[a-f0-9]{32}$/D', $key)) {
                    throw new InvalidArgumentException('Invalid draft request. Reload the purchase page.');
                }
                if (array_key_exists('row_count', $data)) {
                    PurchaseInput::checkRowCount($data['rows'] ?? null, $data['row_count']);
                }
                $rows = PurchaseInput::rows($data['rows'] ?? null);
                $digest = hash('sha256', json_encode([$supplierId, $reference, $rows], JSON_THROW_ON_ERROR));
                $prior = DB::table('pur_drafts')->where('branch_id', $actor->branch_id)->where('request_key', $key)->first();
                if ($prior !== null) {
                    return $prior->request_digest === $digest ? '' : 'This draft request was already used with different data. Reload the purchase page.';
                }
                $supplier = DB::table('pur_suppliers')->where('public_id', $supplierId)->lockForUpdate()->first();
                if ($supplier === null) {
                    throw new InvalidArgumentException('Select an existing supplier.');
                }
                if (DB::table('pur_drafts')->where('branch_id', $actor->branch_id)->where('supplier_id', $supplier->id)->where('reference', $reference)->exists()) {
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
                PurchaseInput::total(array_column($lines, 'billed_amount'));
            } catch (InvalidArgumentException $e) {
                return $e->getMessage();
            }
            $id = DB::table('pur_drafts')->insertGetId(['public_id' => bin2hex(random_bytes(16)), 'branch_id' => $actor->branch_id, 'supplier_id' => $supplier->id, 'supplier_name' => $supplier->name, 'reference' => $reference, 'request_key' => $key, 'request_digest' => $digest, 'created_by' => $actor->employee_id, 'created_at' => $now]);
            foreach ($lines as $index => $line) {
                DB::table('pur_draft_lines')->insert($line + ['draft_id' => $id, 'line_no' => $index + 1]);
            }
            $this->audit($actor, 'purchase_draft', $id, 'create', null, ['reference' => $reference, 'supplier_id' => $supplier->id, 'line_count' => count($lines)], $now);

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
