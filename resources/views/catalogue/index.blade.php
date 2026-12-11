@extends('identity.layout')
@section('title', 'Product catalogue')
@section('content')
<h1>Product catalogue</h1>
<p>Central master data for all branches. Products are separate from stock balances, costs and selling prices. New products remain unpublished.</p>
@if (session()->has('catalogue_message'))<p class="scz-cat-message" role="status">{{ session('catalogue_message') }}</p>@endif
<div class="scz-cat-kpis">
    <article><small>Total catalogue records</small><strong>{{ $count }}</strong></article>
    <article><small>Stock product identities</small><strong>{{ $stockCount }}</strong></article>
    <article><small>Service identities</small><strong>{{ $serviceCount }}</strong></article>
    <article><small>Categories</small><strong>{{ count($categories) }}</strong></article>
</div>
<div class="scz-cat-columns">
<div class="scz-cat-main">
<section class="rounded border p-4">
    <h2>Catalogue records</h2>
    <form class="scz-cat-search" method="get" action="/management/catalogue">
        <label>Search by name, SKU, model or barcode <input name="q" maxlength="100" value="{{ $search }}"></label><button>Search</button><a href="/management/catalogue">Clear</a>
    </form>
    <div class="scz-admin-table"><div class="scz-table-scroll"><table><thead><tr><th scope="col">Product</th><th scope="col">SKU</th><th scope="col">Brand / category</th><th scope="col">Unit / type</th><th scope="col">Web</th><th scope="col">Actions</th></tr></thead><tbody>
    @forelse ($products as $product)
    <tr><td><strong>{{ $product->name }}</strong><br><small>{{ $product->model ?? '—' }}</small></td><td>{{ $product->sku }}<br><small>{{ $product->barcode ?? 'No barcode' }}</small></td><td>{{ $product->brand_name ?? 'Unbranded' }}<br><small>{{ $product->category_name }}</small></td><td>{{ $product->unit_code }}<br><small>{{ ucfirst($product->type) }}</small></td><td>{{ $product->web_published ? 'Published' : 'Unpublished' }}</td><td><a href="#edit-{{ $product->public_id }}">Edit</a></td></tr>
    @empty <tr><td colspan="6">No matching products. Create categories and units, then add a product.</td></tr> @endforelse
    </tbody></table></div></div>
    <div class="scz-cat-page"><span>{{ $products->total() }} matching records · Page {{ $products->currentPage() }} of {{ $products->lastPage() }}</span>
        @if ($products->previousPageUrl())<a href="{{ $products->previousPageUrl() }}">Previous</a>@endif
        @if ($products->nextPageUrl())<a href="{{ $products->nextPageUrl() }}">Next</a>@endif
    </div>
</section>
<section class="rounded border p-4"><h2>Add product or service</h2>
    <p>Enter basic product details first. Leave SKU blank for automatic numbering. Unit and tracking policies are fixed after creation in this slice; stock and price entry are not enabled.</p>
    @if (count($categories) === 0 || count($units) === 0)<p>Create at least one category and unit first.</p>@else
    <form method="post" action="/management/catalogue/products" class="scz-cat-form">@csrf
        @include('catalogue.product-fields', ['item' => null])
        <label class="block">SKU (optional) <input name="sku" maxlength="64" placeholder="Automatically generated"></label>
        <label class="block">Type <select name="type"><option value="stock">Stock product</option><option value="service">Service</option></select></label>
        @foreach (['base_unit'=>'Base unit','purchase_unit'=>'Purchase unit','sale_unit'=>'Sale unit'] as $field => $title)
        <label class="block">{{ $title }} <select name="{{ $field }}" @if ($field === 'base_unit') required @endif><option value="">{{ $field === 'base_unit' ? 'Select unit' : 'Same as base unit' }}</option>@foreach ($units as $unit)<option value="{{ $unit->id }}">{{ $unit->code }} — {{ $unit->name }}</option>@endforeach</select></label>
        @endforeach
        <label class="block">Purchase conversion (base units per purchase unit) <input name="purchase_factor" inputmode="decimal" value="1" required></label>
        <label class="block">Sale conversion (base units per sale unit) <input name="sale_factor" inputmode="decimal" value="1" required></label>
        <label class="block">Warranty months <input name="warranty_months" inputmode="numeric" value="0" required></label>
        <label class="block"><input type="checkbox" name="divisible" value="yes"> Allow fractional base quantities</label>
        <label class="block"><input type="checkbox" name="serial_required" value="yes"> Serial number required</label>
        <label class="block"><input type="checkbox" name="batch_tracking" value="yes"> Batch/lot tracking</label>
        <button>Create product</button>
    </form>@endif
</section>
@if (count($categories) > 0 && count($units) > 0)
<section class="rounded border p-4">
    <h2>Quick product entry</h2>
    <p>Enter several ordinary stock products at once. Empty rows are ignored; if any row is invalid, none of the rows are saved. Units default to the base unit and conversion 1. Select tracking policies if required; use the full form for services or special unit conversions.</p>
    <form method="post" action="/management/catalogue/quick-products" class="scz-cat-quick">@csrf
        <div class="scz-table-scroll"><table><thead><tr><th scope="col">#</th><th scope="col">Product name</th><th scope="col">Model</th><th scope="col">Category</th><th scope="col">Brand</th><th scope="col">Base unit</th><th scope="col">SKU (optional)</th><th scope="col">Barcode (optional)</th><th scope="col">Fractional</th><th scope="col">Serial</th><th scope="col">Batch</th></tr></thead><tbody>
        @for ($i = 0; $i < 10; $i++)
        <tr><th scope="row">{{ $i + 1 }}</th>
            <td><input aria-label="Row {{ $i + 1 }} product name" name="rows[{{ $i }}][name]" maxlength="160" value="{{ is_string(old('rows.'.$i.'.name')) ? old('rows.'.$i.'.name') : '' }}"></td>
            <td><input aria-label="Row {{ $i + 1 }} model" name="rows[{{ $i }}][model]" maxlength="120" value="{{ is_string(old('rows.'.$i.'.model')) ? old('rows.'.$i.'.model') : '' }}"></td>
            <td><select aria-label="Row {{ $i + 1 }} category" name="rows[{{ $i }}][category]"><option value="">Select</option>@foreach ($categories as $category)<option value="{{ $category->id }}" @selected(old('rows.'.$i.'.category') === (string) $category->id)>{{ $category->name }}</option>@endforeach</select></td>
            <td><select aria-label="Row {{ $i + 1 }} brand" name="rows[{{ $i }}][brand]"><option value="">Unbranded</option>@foreach ($brands as $brand)<option value="{{ $brand->id }}" @selected(old('rows.'.$i.'.brand') === (string) $brand->id)>{{ $brand->name }}</option>@endforeach</select></td>
            <td><select aria-label="Row {{ $i + 1 }} base unit" name="rows[{{ $i }}][base_unit]"><option value="">Select</option>@foreach ($units as $unit)<option value="{{ $unit->id }}" @selected(old('rows.'.$i.'.base_unit') === (string) $unit->id)>{{ $unit->name }}</option>@endforeach</select></td>
            <td><input aria-label="Row {{ $i + 1 }} SKU" name="rows[{{ $i }}][sku]" maxlength="64" placeholder="Auto" value="{{ is_string(old('rows.'.$i.'.sku')) ? old('rows.'.$i.'.sku') : '' }}"></td>
            <td><input aria-label="Row {{ $i + 1 }} barcode" name="rows[{{ $i }}][barcode]" maxlength="64" value="{{ is_string(old('rows.'.$i.'.barcode')) ? old('rows.'.$i.'.barcode') : '' }}"></td>
            @foreach (['divisible' => 'fractional quantities', 'serial_required' => 'serial numbers', 'batch_tracking' => 'batch tracking'] as $flag => $label)
            <td><input type="checkbox" aria-label="Row {{ $i + 1 }} {{ $label }}" name="rows[{{ $i }}][{{ $flag }}]" value="yes" @checked(old('rows.'.$i.'.'.$flag) === 'yes')></td>
            @endforeach
        </tr>
        @endfor
        </tbody></table></div>
        <button>Save product rows</button>
    </form>
</section>
@endif
@foreach ($products as $product)
<details id="edit-{{ $product->public_id }}" class="scz-cat-edit"><summary>Edit {{ $product->sku }} — {{ $product->name }}</summary>
<form method="post" action="/management/catalogue/products/{{ $product->public_id }}">@csrf<input type="hidden" name="version" value="{{ $product->version }}">
    <p>SKU, product type, units, conversion factors and tracking policy remain locked.</p>
    <label class="block">Warranty months <input name="warranty_months" inputmode="numeric" value="{{ $product->warranty_months }}" required></label>
    @include('catalogue.product-fields', ['item' => $product])
    <button>Save descriptive changes</button>
</form></details>
@endforeach
</div>
<aside class="scz-cat-side">
@foreach (['category'=>$categories,'brand'=>$brands,'unit'=>$units] as $kind => $records)
<section class="rounded border p-4"><h2>{{ ucfirst($kind) }} master data ({{ count($records) }})</h2>
    <details><summary>Existing {{ $kind }} records</summary><ul>@forelse ($records as $record)<li>{{ $record->code }} · {{ $record->name }}</li>@empty<li>No records yet.</li>@endforelse</ul></details>
    <form method="post" action="/management/catalogue/masters/{{ $kind }}">@csrf
        <label>Code (optional) <input name="master_code" maxlength="32" placeholder="Generated from name"></label><label>Name <input name="name" maxlength="120" required></label>
        @if ($kind === 'category')<label>Technical category type <select name="category_kind">@foreach ($attributeTypes as $key => $fields)<option value="{{ $key }}">{{ ucfirst($key) }}</option>@endforeach</select></label>@endif
        <button>Add {{ $kind }}</button>
    </form>
</section>
@endforeach
</aside>
</div>
@endsection
