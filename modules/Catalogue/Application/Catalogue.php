<?php

declare(strict_types=1);

namespace Modules\Catalogue\Application;

use Illuminate\Support\Facades\DB;
use InvalidArgumentException;
use Modules\Catalogue\Domain\CatalogueInput;
use Modules\Identity\PublicApi\CatalogueAccess;
use stdClass;

final readonly class Catalogue
{
    public function __construct(private CatalogueAccess $access) {}

    /** @return array<string, mixed>|null */
    public function listing(string $token, string $fp, int $now, string $search = '', int $page = 1, string $edit = ''): ?array
    {
        return DB::transaction(function () use ($token, $fp, $now, $search, $page, $edit): ?array {
            if ($this->access->authorize($token, $fp, $now) === null) {
                return null;
            }
            $query = DB::table('cat_products as p')->join('cat_categories as c', 'c.id', '=', 'p.category_id')
                ->leftJoin('cat_brands as b', 'b.id', '=', 'p.brand_id')->join('cat_units as u', 'u.id', '=', 'p.base_unit_id')
                ->leftJoin('cat_families as f', 'f.id', '=', 'p.family_id');
            if ($search !== '') {
                $query->where(function ($q) use ($search): void {
                    $q->where('p.name', 'like', '%'.$search.'%')->orWhere('p.sku', 'like', '%'.$search.'%')->orWhere('p.model', 'like', '%'.$search.'%')->orWhere('p.barcode', 'like', '%'.$search.'%')->orWhere('f.name', 'like', '%'.$search.'%')->orWhere('b.name', 'like', '%'.$search.'%')->orWhere('c.name', 'like', '%'.$search.'%');
                });
            }

            return [
                'products' => $query->select('p.*', 'c.name as category_name', 'b.name as brand_name', 'u.code as unit_code', 'f.name as family_name')->selectSub(DB::table('cat_product_media as l')->join('media_assets as m', 'm.id', '=', 'l.media_id')->whereColumn('l.product_id', 'p.id')->where('l.is_primary', true)->where('m.kind', 'image')->select('m.public_id')->limit(1), 'primary_media')->orderBy('p.name')->orderBy('p.id')->paginate(25, ['*'], 'page', $page)->appends(['q' => $search]),
                'editing' => $edit === '' ? null : DB::table('cat_products')->where('public_id', $edit)->first(),
                'categories' => DB::table('cat_categories')->orderBy('name')->get(),
                'brands' => DB::table('cat_brands')->orderBy('name')->get(),
                'units' => DB::table('cat_units')->orderBy('name')->get(),
                'families' => DB::table('cat_families')->orderBy('name')->get(),
                'count' => DB::table('cat_products')->count(),
                'stockCount' => DB::table('cat_products')->where('type', 'stock')->count(),
                'serviceCount' => DB::table('cat_products')->where('type', 'service')->count(),
            ];
        }, 3);
    }

    /** @param array<string, mixed> $data */
    public function master(string $token, string $fp, int $now, string $kind, array $data): ?string
    {
        return DB::transaction(function () use ($token, $fp, $now, $kind, $data): ?string {
            $actor = $this->access->authorize($token, $fp, $now, true);
            if ($actor === null) {
                return null;
            }
            try {
                $table = match ($kind) {
                    'category' => 'cat_categories', 'brand' => 'cat_brands', 'unit' => 'cat_units', 'family' => 'cat_families',
                    default => throw new InvalidArgumentException('Invalid master data type.'),
                };
                $name = CatalogueInput::text($data['name'] ?? null, 120) ?? '';
                if (isset($data['record_id'])) {
                    $id = CatalogueInput::id($data['record_id']);
                    $old = DB::table($table)->where('id', $id)->lockForUpdate()->first();
                    if ($old === null || $old->name !== ($data['expected_name'] ?? null)) {
                        return 'Master record changed. Reload before editing.';
                    }
                    if (DB::table($table)->where('id', '<>', $id)->where('name', $name)->exists()) {
                        return 'Master name already exists.';
                    }
                    if ($name !== $old->name) {
                        DB::table($table)->where('id', $id)->update(['name' => $name]);
                        $this->audit($actor, $kind, $id, 'update', (array) $old, array_replace((array) $old, ['name' => $name]), null, $now);
                    }

                    return '';
                }
                $code = CatalogueInput::optionalCode($data['master_code'] ?? null, 32);
                if ($code === null) {
                    $stem = CatalogueInput::masterCode($name, strtoupper($kind));
                    $code = $stem;
                    for ($i = 2; DB::table($table)->where('code', $code)->exists(); $i++) {
                        if ($i > 1000) {
                            return 'Automatic code unavailable; enter a unique code.';
                        }
                        $code = substr($stem, 0, 26).'-'.$i;
                    }
                }
                $row = ['code' => $code, 'name' => $name];
                if ($kind === 'category') {
                    $type = $data['category_kind'] ?? null;
                    if (! is_string($type) || ! array_key_exists($type, CatalogueInput::ATTRIBUTES)) {
                        throw new InvalidArgumentException('Choose a technical category type.');
                    }
                    $row['kind'] = $type;
                }
                if (DB::table($table)->where('code', $row['code'])->exists() || DB::table($table)->where('name', $row['name'])->exists()) {
                    return 'Master code or name already exists.';
                }
                $id = DB::table($table)->insertGetId($row);
                $this->audit($actor, $kind, $id, 'create', null, $row, null, $now);

                return '';
            } catch (InvalidArgumentException $e) {
                return $e->getMessage();
            }
        }, 3);
    }

    /** @param array<string, mixed> $data */
    public function product(string $token, string $fp, int $now, array $data, ?string $publicId = null, ?string &$createdSku = null): ?string
    {
        $createdSku = null;

        return DB::transaction(function () use ($token, $fp, $now, $data, $publicId, &$createdSku): ?string {
            $actor = $this->access->authorize($token, $fp, $now, true);
            if ($actor === null) {
                return null;
            }
            try {
                $old = $publicId === null ? null : DB::table('cat_products')->where('public_id', $publicId)->lockForUpdate()->first();
                if ($publicId !== null && ($old === null || (int) $old->version !== CatalogueInput::id($data['version'] ?? null))) {
                    return 'Record changed or is unavailable. Reload and review before editing.';
                }
                $name = CatalogueInput::text($data['name'] ?? null, 160) ?? '';
                $model = CatalogueInput::text($data['model'] ?? null, 120, true);
                $barcode = CatalogueInput::text($data['barcode'] ?? null, 64, true);
                if ($barcode !== null && ! preg_match('/^[A-Za-z0-9._-]+$/D', $barcode)) {
                    return 'Barcode contains invalid characters.';
                }
                $barcode = $barcode === null ? null : strtoupper($barcode);
                $brand = ($data['brand'] ?? '') === '' ? null : CatalogueInput::id($data['brand']);
                if ($brand !== null && ! DB::table('cat_brands')->where('id', $brand)->exists()) {
                    return 'Brand does not exist.';
                }
                $category = CatalogueInput::id($data['category'] ?? null);
                $categoryRow = DB::table('cat_categories')->where('id', $category)->first();
                if ($categoryRow === null) {
                    return 'Category does not exist.';
                }
                $attrs = CatalogueInput::attributes((string) $categoryRow->kind, $data['attributes'] ?? []);
                $key = CatalogueInput::duplicateKey($name, $model, $brand);
                $reason = CatalogueInput::text($data['reason'] ?? null, 240, true);
                $other = DB::table('cat_products');
                if ($old !== null) {
                    $other->where('id', '<>', $old->id);
                }
                if ($barcode !== null && (clone $other)->where('barcode', $barcode)->exists()) {
                    return 'Barcode already belongs to another product.';
                }
                if ((clone $other)->where('identity_key', $key)->exists() && $reason === null) {
                    return 'Similar name/model/brand exists. Review the catalogue and provide a reason only if this is a legitimate separate product.';
                }
                $row = ['name' => $name, 'model' => $model, 'barcode' => $barcode, 'brand_id' => $brand, 'category_id' => $category, 'attributes' => json_encode($attrs, JSON_THROW_ON_ERROR), 'identity_key' => $key];
                if (array_key_exists('family', $data)) {
                    $family = ($data['family'] ?? '') === '' ? null : CatalogueInput::id($data['family']);
                    if ($family !== null && ! DB::table('cat_families')->where('id', $family)->exists()) {
                        return 'Product family does not exist.';
                    }
                    $row['family_id'] = $family;
                }
                if (array_key_exists('description', $data)) {
                    $row['description'] = CatalogueInput::description($data['description']);
                }
                foreach (['seo_title' => 120, 'seo_description' => 320] as $field => $limit) {
                    if (array_key_exists($field, $data)) {
                        $row[$field] = CatalogueInput::text($data[$field], $limit, true);
                    }
                }
                if (array_key_exists('slug', $data)) {
                    $slug = CatalogueInput::slug($data['slug']);
                    if ($slug !== null && (clone $other)->where('slug', $slug)->exists()) {
                        return 'Web slug already exists.';
                    }
                    $row['slug'] = $slug;
                }
                if ($old === null) {
                    $sku = CatalogueInput::optionalCode($data['sku'] ?? null, 64);
                    if ($sku === null) {
                        // Identity lock serializes catalogue writes; the unique index is the final guard.
                        $next = (int) DB::table('cat_products')->max('id') + 1;
                        for ($i = 0; $i < 1000; $i++) {
                            $candidate = sprintf('SCZ-%08d', $next + $i);
                            if (! DB::table('cat_products')->where('sku', $candidate)->exists()) {
                                $sku = $candidate;
                                break;
                            }
                        }
                        if ($sku === null) {
                            return 'Automatic SKU unavailable; enter a unique SKU.';
                        }
                    }
                    if (DB::table('cat_products')->where('sku', $sku)->exists()) {
                        return 'SKU already exists. Every independently stocked variant needs a distinct SKU.';
                    }
                    $type = $data['type'] ?? null;
                    if (! in_array($type, ['stock', 'service'], true)) {
                        return 'Invalid product type.';
                    }
                    $divisible = ($data['divisible'] ?? '') === 'yes';
                    $serial = ($data['serial_required'] ?? '') === 'yes';
                    $batch = ($data['batch_tracking'] ?? '') === 'yes';
                    if (($serial && $divisible) || ($type === 'service' && ($serial || $batch))) {
                        return 'Serial-controlled items must be whole stock units; services cannot track physical serials or batches.';
                    }
                    $base = CatalogueInput::id($data['base_unit'] ?? null);
                    $purchaseValue = $data['purchase_unit'] ?? '';
                    $saleValue = $data['sale_unit'] ?? '';
                    $purchase = $purchaseValue === '' ? $base : CatalogueInput::id($purchaseValue);
                    $sale = $saleValue === '' ? $base : CatalogueInput::id($saleValue);
                    foreach ([$base, $purchase, $sale] as $unit) {
                        if (! DB::table('cat_units')->where('id', $unit)->exists()) {
                            return 'Selected unit does not exist.';
                        }
                    }
                    $pf = CatalogueInput::factor($data['purchase_factor'] ?? '1', ! $divisible);
                    $sf = CatalogueInput::factor($data['sale_factor'] ?? '1', ! $divisible);
                    if (($base === $purchase && $pf !== '1.000000') || ($base === $sale && $sf !== '1.000000') || ($purchase === $sale && $pf !== $sf)) {
                        return 'The same unit must always have the same conversion; base unit factor is one.';
                    }
                    $warranty = $data['warranty_months'] ?? '0';
                    if (! is_string($warranty) || ! preg_match('/^(0|[1-9][0-9]{0,2})$/D', $warranty) || (int) $warranty > 600) {
                        return 'Warranty must be 0–600 months.';
                    }
                    $row += ['sku' => $sku, 'public_id' => bin2hex(random_bytes(16)), 'type' => $type, 'divisible' => $divisible, 'serial_required' => $serial, 'batch_tracking' => $batch, 'base_unit_id' => $base, 'purchase_unit_id' => $purchase, 'sale_unit_id' => $sale, 'purchase_factor' => $pf, 'sale_factor' => $sf, 'warranty_months' => (int) $warranty, 'active' => true, 'web_published' => false, 'version' => 1];
                    $id = DB::table('cat_products')->insertGetId($row);
                    $this->audit($actor, 'product', $id, 'create', null, $row, $reason, $now);
                    $createdSku = $sku;
                } else {
                    if (array_key_exists('warranty_months', $data)) {
                        $warranty = $data['warranty_months'];
                        if (! is_string($warranty) || ! preg_match('/^(0|[1-9][0-9]{0,2})$/D', $warranty) || (int) $warranty > 600) {
                            return 'Warranty must be 0–600 months.';
                        }
                        $row['warranty_months'] = (int) $warranty;
                    }
                    $row['version'] = (int) $old->version + 1;
                    DB::table('cat_products')->where('id', $old->id)->update($row);
                    $this->audit($actor, 'product', (int) $old->id, 'update', (array) $old, array_replace((array) $old, $row), $reason, $now);
                }

                return '';
            } catch (InvalidArgumentException $e) {
                return $e->getMessage();
            }
        }, 3);
    }

    public function quickProducts(string $token, string $fp, int $now, mixed $rows): ?string
    {
        // Own only this transaction/savepoint, preserving any caller transaction.
        $connection = DB::connection();
        $level = $connection->transactionLevel();
        $connection->beginTransaction();
        try {
            if ($this->access->authorize($token, $fp, $now, true) === null) {
                $connection->commit();

                return null;
            }
            try {
                $validatedRows = CatalogueInput::quickRows($rows);
            } catch (InvalidArgumentException $e) {
                return $e->getMessage();
            }
            $saved = 0;
            foreach ($validatedRows as $index => $fields) {
                if (array_filter($fields, static fn (string $value): bool => $value !== '') === []) {
                    continue;
                }
                $result = $this->product($token, $fp, $now, $fields + ['type' => 'stock']);
                if ($result === null) {
                    throw new \LogicException('Catalogue authorization changed inside transaction.');
                }
                if ($result !== '') {
                    return 'Row '.($index + 1).': '.$result.' No rows saved.';
                }
                $saved++;
            }
            $connection->commit();

            return $saved === 0 ? 'Enter at least one product row.' : '';
        } finally {
            if ($connection->transactionLevel() > $level) {
                $connection->rollBack($level);
            }
        }
    }

    public function standardUnits(string $token, string $fp, int $now): ?string
    {
        $connection = DB::connection();
        $level = $connection->transactionLevel();
        $connection->beginTransaction();
        try {
            if ($this->access->authorize($token, $fp, $now, true) === null) {
                return null;
            }
            foreach (['PCS' => 'Piece', 'CTN' => 'Carton', 'M' => 'Metre', 'ROLL' => 'Roll', 'SET' => 'Set', 'PAIR' => 'Pair', 'JOB' => 'Job'] as $code => $name) {
                if (DB::table('cat_units')->where('name', $name)->exists()) {
                    continue;
                }
                if (DB::table('cat_units')->where('code', $code)->exists()) {
                    return 'Standard unit code '.$code.' already has a different name. Review your units first.';
                }
                $result = $this->master($token, $fp, $now, 'unit', ['master_code' => $code, 'name' => $name]);
                if ($result !== '') {
                    return $result;
                }
            }
            $connection->commit();

            return '';
        } finally {
            if ($connection->transactionLevel() > $level) {
                $connection->rollBack($level);
            }
        }
    }

    /** @return array{message: string, rows: list<array<string, string>>}|null */
    public function importProducts(string $token, string $fp, int $now, mixed $csv, bool $save): ?array
    {
        $connection = DB::connection();
        $level = $connection->transactionLevel();
        $connection->beginTransaction();
        try {
            if ($this->access->authorize($token, $fp, $now, true) === null) {
                return null;
            }
            try {
                $rows = CatalogueInput::csvRows($csv);
            } catch (InvalidArgumentException $e) {
                return ['message' => $e->getMessage(), 'rows' => []];
            }
            $resolved = [];
            foreach ($rows as $index => $row) {
                $fields = $row;
                foreach (['category' => 'cat_categories', 'brand' => 'cat_brands', 'base_unit' => 'cat_units'] as $field => $table) {
                    if ($field === 'brand' && $row[$field] === '') {
                        continue;
                    }
                    $id = DB::table($table)->where('code', $row[$field])->value('id');
                    if ($id === null) {
                        return ['message' => 'CSV row '.($index + 2).': unknown '.$field.' code. No products saved.', 'rows' => []];
                    }
                    $fields[$field] = (string) $id;
                }
                $resolved[] = $fields;
            }
            if (! $save) {
                $connection->commit();

                return ['message' => 'Preview: codes resolved. Product validation and duplicate checks run on save.', 'rows' => $rows];
            }
            foreach ($resolved as $index => $fields) {
                $result = $this->product($token, $fp, $now, $fields + ['type' => 'stock']);
                if ($result === null) {
                    return null;
                }
                if ($result !== '') {
                    return ['message' => 'CSV row '.($index + 2).': '.$result.' No products saved.', 'rows' => []];
                }
            }
            $connection->commit();

            return ['message' => count($resolved).' products imported successfully.', 'rows' => []];
        } finally {
            if ($connection->transactionLevel() > $level) {
                $connection->rollBack($level);
            }
        }
    }

    /** @param array<string, mixed>|null $before @param array<string, mixed> $after */
    private function audit(stdClass $actor, string $entity, int $id, string $action, ?array $before, array $after, ?string $reason, int $now): void
    {
        DB::table('cat_events')->insert(['actor_id' => $actor->employee_id, 'branch_id' => $actor->branch_id, 'entity_type' => $entity, 'entity_id' => $id, 'action' => $action, 'before_state' => $before === null ? null : json_encode($before, JSON_THROW_ON_ERROR), 'after_state' => json_encode($after, JSON_THROW_ON_ERROR), 'reason' => $reason, 'occurred_at' => $now]);
    }
}
