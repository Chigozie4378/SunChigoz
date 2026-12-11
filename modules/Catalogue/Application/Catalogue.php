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
    public function listing(string $token, string $fp, int $now, string $search = '', int $page = 1): ?array
    {
        return DB::transaction(function () use ($token, $fp, $now, $search, $page): ?array {
            if ($this->access->authorize($token, $fp, $now) === null) {
                return null;
            }
            $query = DB::table('cat_products as p')->join('cat_categories as c', 'c.id', '=', 'p.category_id')
                ->leftJoin('cat_brands as b', 'b.id', '=', 'p.brand_id')->join('cat_units as u', 'u.id', '=', 'p.base_unit_id');
            if ($search !== '') {
                $query->where(function ($q) use ($search): void {
                    $q->where('p.name', 'like', '%'.$search.'%')->orWhere('p.sku', 'like', '%'.$search.'%')->orWhere('p.model', 'like', '%'.$search.'%')->orWhere('p.barcode', 'like', '%'.$search.'%');
                });
            }

            return [
                'products' => $query->orderBy('p.name')->orderBy('p.id')->paginate(25, ['p.*', 'c.name as category_name', 'b.name as brand_name', 'u.code as unit_code'], 'page', $page)->appends(['q' => $search]),
                'categories' => DB::table('cat_categories')->orderBy('name')->get(),
                'brands' => DB::table('cat_brands')->orderBy('name')->get(),
                'units' => DB::table('cat_units')->orderBy('name')->get(),
                'count' => DB::table('cat_products')->count(),
                'stockCount' => DB::table('cat_products')->where('type', 'stock')->count(),
                'serviceCount' => DB::table('cat_products')->where('type', 'service')->count(),
            ];
        }, 3);
    }

    /** @param array<string, mixed> $data */
    public function master(string $token, string $fp, int $now, string $kind, array $data, string $code): ?string
    {
        return DB::transaction(function () use ($token, $fp, $now, $kind, $data, $code): ?string {
            $actor = $this->access->authorize($token, $fp, $now, true, $code);
            if ($actor === null) {
                return null;
            }
            try {
                $table = match ($kind) {
                    'category' => 'cat_categories', 'brand' => 'cat_brands', 'unit' => 'cat_units',
                    default => throw new InvalidArgumentException('Invalid master data type.'),
                };
                $row = ['code' => CatalogueInput::code($data['master_code'] ?? null, 32), 'name' => CatalogueInput::text($data['name'] ?? null, 120)];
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
    public function product(string $token, string $fp, int $now, array $data, string $code, ?string $publicId = null): ?string
    {
        return DB::transaction(function () use ($token, $fp, $now, $data, $code, $publicId): ?string {
            $actor = $this->access->authorize($token, $fp, $now, true, $code);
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
                if ($old === null) {
                    $sku = CatalogueInput::code($data['sku'] ?? null, 64);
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
                    $purchase = CatalogueInput::id($data['purchase_unit'] ?? null);
                    $sale = CatalogueInput::id($data['sale_unit'] ?? null);
                    foreach ([$base, $purchase, $sale] as $unit) {
                        if (! DB::table('cat_units')->where('id', $unit)->exists()) {
                            return 'Selected unit does not exist.';
                        }
                    }
                    $pf = CatalogueInput::factor($data['purchase_factor'] ?? null, ! $divisible);
                    $sf = CatalogueInput::factor($data['sale_factor'] ?? null, ! $divisible);
                    if (($base === $purchase && $pf !== '1.000000') || ($base === $sale && $sf !== '1.000000') || ($purchase === $sale && $pf !== $sf)) {
                        return 'The same unit must always have the same conversion; base unit factor is one.';
                    }
                    $warranty = $data['warranty_months'] ?? null;
                    if (! is_string($warranty) || ! preg_match('/^(0|[1-9][0-9]{0,2})$/D', $warranty) || (int) $warranty > 600) {
                        return 'Warranty must be 0–600 months.';
                    }
                    $row += ['sku' => $sku, 'public_id' => bin2hex(random_bytes(16)), 'type' => $type, 'divisible' => $divisible, 'serial_required' => $serial, 'batch_tracking' => $batch, 'base_unit_id' => $base, 'purchase_unit_id' => $purchase, 'sale_unit_id' => $sale, 'purchase_factor' => $pf, 'sale_factor' => $sf, 'warranty_months' => (int) $warranty, 'active' => true, 'web_published' => false, 'version' => 1];
                    $id = DB::table('cat_products')->insertGetId($row);
                    $this->audit($actor, 'product', $id, 'create', null, $row, $reason, $now);
                } else {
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

    /** @param array<string, mixed>|null $before @param array<string, mixed> $after */
    private function audit(stdClass $actor, string $entity, int $id, string $action, ?array $before, array $after, ?string $reason, int $now): void
    {
        DB::table('cat_events')->insert(['actor_id' => $actor->employee_id, 'branch_id' => $actor->branch_id, 'entity_type' => $entity, 'entity_id' => $id, 'action' => $action, 'before_state' => $before === null ? null : json_encode($before, JSON_THROW_ON_ERROR), 'after_state' => json_encode($after, JSON_THROW_ON_ERROR), 'reason' => $reason, 'occurred_at' => $now]);
    }
}
