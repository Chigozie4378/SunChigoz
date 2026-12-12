<?php

declare(strict_types=1);

namespace Modules\Catalogue\Application;

use Illuminate\Support\Facades\DB;
use Modules\Catalogue\PublicApi\PurchaseProducts;
use stdClass;

final class DatabasePurchaseProducts implements PurchaseProducts
{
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
