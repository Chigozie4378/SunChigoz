<?php

declare(strict_types=1);

namespace Modules\Catalogue\Application;

use Illuminate\Support\Facades\DB;
use Modules\Catalogue\Domain\CatalogueInput;
use Modules\Catalogue\PublicApi\PurchaseProducts;
use Modules\Identity\PublicApi\CatalogueAccess;
use stdClass;

final readonly class DatabasePurchaseProducts implements PurchaseProducts
{
    public function __construct(private CatalogueAccess $access, private Catalogue $catalogue) {}

    public function creationOptions(string $token, string $fp, int $now): ?array
    {
        return DB::transaction(function () use ($token, $fp, $now): ?array {
            if ($this->access->authorize($token, $fp, $now, true) === null) {
                return null;
            }

            return [
                'categories' => array_values(DB::table('cat_categories')->orderBy('name')->get(['id', 'name', 'kind'])->all()),
                'brands' => array_values(DB::table('cat_brands')->orderBy('name')->get(['id', 'name'])->all()),
                'units' => array_values(DB::table('cat_units')->orderBy('name')->get(['id', 'name', 'code'])->all()),
                'attributeTypes' => CatalogueInput::ATTRIBUTES,
            ];
        }, 3);
    }

    public function create(string $token, string $fp, int $now, array $data): ?array
    {
        // Use the same owner validation, permissions, duplicate checks, SKU allocator and audit as Catalogue.
        $sku = null;
        $message = $this->catalogue->product($token, $fp, $now, array_replace($data, ['type' => 'stock']), null, $sku);

        if ($message === null) {
            return null;
        }
        $result = ['message' => $message, 'sku' => $sku];
        if ($message === '' && $sku !== null) {
            $product = DB::table('cat_products')->where('sku', $sku)->first();
            if ($product !== null) {
                $result += ['name' => (string) $product->name, 'model' => (string) $product->model, 'brand' => (string) DB::table('cat_brands')->where('id', $product->brand_id)->value('name')];
            }
        }

        return $result;
    }

    public function resolve(string $identifier): ?stdClass
    {
        $matches = DB::table('cat_products')->where('active', true)->where('type', 'stock')
            ->where(function ($query) use ($identifier): void {
                $query->where('sku', $identifier)->orWhere('barcode', $identifier);
            })->orderBy('id')->limit(2)->lockForUpdate()->get();
        if ($matches->count() !== 1) {
            return null;
        }
        $product = $matches->first();
        if ($product === null) {
            return null;
        }
        $product->unit_code = DB::table('cat_units')->where('id', $product->purchase_unit_id)->value('code');

        return $product;
    }

    public function resolveIdentity(string $name, string $model, string $brand): ?stdClass
    {
        $brandId = null;
        if ($brand !== '') {
            $brands = DB::table('cat_brands')->where('name', $brand)->limit(2)->get(['id']);
            if ($brands->count() !== 1) {
                return null;
            }
            $brandRow = $brands->first();
            if ($brandRow === null) {
                return null;
            }
            $brandId = (int) $brandRow->id;
        }
        $key = CatalogueInput::duplicateKey($name, $model === '' ? null : $model, $brandId);
        // Include inactive/service identities when detecting ambiguity; never reuse them as stock.
        $matches = DB::table('cat_products')->where('identity_key', $key)->orderBy('id')->limit(2)->lockForUpdate()->get();
        if ($matches->count() !== 1) {
            return null;
        }
        $product = $matches->first();
        if ($product === null || ! $product->active || $product->type !== 'stock') {
            return null;
        }
        $product->unit_code = DB::table('cat_units')->where('id', $product->purchase_unit_id)->value('code');

        return $product;
    }

    public function search(string $query): array
    {
        if ($query === '') {
            return [];
        }
        $rows = DB::table('cat_products as p')->join('cat_units as u', 'u.id', '=', 'p.purchase_unit_id')
            ->leftJoin('cat_brands as b', 'b.id', '=', 'p.brand_id')->where('p.active', true)->where('p.type', 'stock')
            ->where(function ($builder) use ($query): void {
                $like = '%'.$query.'%';
                $builder->where('p.sku', 'like', $like)->orWhere('p.barcode', 'like', $like)->orWhere('p.name', 'like', $like)->orWhere('p.model', 'like', $like)->orWhere('b.name', 'like', $like);
            })->orderBy('p.name')->orderBy('p.id')->limit(15)->get(['p.sku', 'p.name', 'p.model', 'b.name as brand', 'u.code as unit']);

        return $rows->map(static fn (stdClass $row): array => ['sku' => (string) $row->sku, 'name' => (string) $row->name, 'model' => (string) $row->model, 'brand' => (string) $row->brand, 'unit' => (string) $row->unit])->values()->all();
    }
}
