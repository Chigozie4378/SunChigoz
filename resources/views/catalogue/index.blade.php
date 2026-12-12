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
<nav class="scz-cat-actions" aria-label="Catalogue sections">
@foreach (['products'=>'Products','add'=>'Add product','quick'=>'Quick entry','import'=>'Import CSV','category'=>'Categories','brand'=>'Brands','unit'=>'Units','family'=>'Families'] as $key => $label)
<a href="/management/catalogue?section={{ $key }}" @if ($section === $key) aria-current="page" @endif>{{ $label }}</a>
@endforeach
<a href="/management/gallery">Media gallery</a>
</nav>
<div class="scz-cat-main scz-cat-section">
@if ($section === 'products')
<section class="rounded border p-4">
    <h2>Catalogue records</h2>
    <form class="scz-cat-search" method="get" action="/management/catalogue" data-scz-live-search="catalogue-results">
        <label>Search by name, SKU, model, barcode, brand, category or family <input type="search" name="q" maxlength="100" value="{{ $search }}" autocomplete="off"></label><a href="/management/catalogue">Clear</a><span data-scz-search-status role="status"></span>
    </form>
    <div id="catalogue-results" aria-live="polite"><div class="scz-admin-table"><div class="scz-table-scroll"><table><thead><tr><th scope="col">Product</th><th scope="col">SKU</th><th scope="col">Brand / category</th><th scope="col">Unit / type</th><th scope="col">Web</th><th scope="col">Actions</th></tr></thead><tbody>
    @forelse ($products as $product)
    <tr><td><div class="scz-product-cell">@if ($product->primary_media)<img loading="lazy" width="48" height="48" src="/management/gallery/file/{{ $product->primary_media }}/thumb" alt="">@endif<div><strong>{{ $product->name }}</strong><br><small>{{ $product->model ?? '—' }}</small>@if ($product->family_name)<br><small>Family: {{ $product->family_name }}</small>@endif</div></div></td><td>{{ $product->sku }}<br><small>{{ $product->barcode ?? 'No barcode' }}</small></td><td>{{ $product->brand_name ?? 'Unbranded' }}<br><small>{{ $product->category_name }}</small></td><td>{{ $product->unit_code }}<br><small>{{ ucfirst($product->type) }}</small></td><td>{{ $product->web_published ? 'Published' : 'Unpublished' }}</td><td><a href="/management/catalogue?section=edit&amp;edit={{ $product->public_id }}">Edit</a><br><a href="/management/gallery?product={{ $product->public_id }}">Pick media</a></td></tr>
    @empty <tr><td colspan="6">No matching products. Create categories and units, then add a product.</td></tr> @endforelse
    </tbody></table></div></div>
    <div class="scz-cat-page"><span>{{ $products->total() }} matching records · Page {{ $products->currentPage() }} of {{ $products->lastPage() }}</span>
        @if ($products->previousPageUrl())<a href="{{ $products->previousPageUrl() }}">Previous</a>@endif
        @if ($products->nextPageUrl())<a href="{{ $products->nextPageUrl() }}">Next</a>@endif
    </div></div>
</section>
@elseif ($section === 'add')
<section id="add-product" class="rounded border p-4"><h2>Add product or service</h2>
    <p>Enter basic product details first. Leave SKU blank for automatic numbering. Unit and tracking policies are fixed after creation in this slice; stock and price entry are not enabled.</p>
    @if (count($categories) === 0 || count($units) === 0)<p class="scz-cat-message">Before saving, <a href="/management/catalogue?section=category">add a category</a> and <a href="/management/catalogue?section=unit">add a unit</a> (or install standard units).</p>@endif
    <form method="post" action="/management/catalogue/products" class="scz-cat-form scz-product-form" data-scz-product-form>@csrf
        @include('catalogue.form-nav', ['creating' => true])
        <fieldset data-scz-step="basic" class="scz-product-panel"><legend>Basic information</legend>
        @include('catalogue.product-fields', ['item' => null])
        <label class="block">SKU (optional) <input name="sku" maxlength="64" placeholder="Automatically generated"></label>
        <label class="block">Type <select name="type"><option value="stock">Stock product</option><option value="service">Service</option></select></label>
        </fieldset><fieldset data-scz-step="units" class="scz-product-panel"><legend>Units and conversions</legend>
        @foreach (['base_unit'=>'Base unit','purchase_unit'=>'Purchase unit','sale_unit'=>'Sale unit'] as $field => $title)
        <label class="block">{{ $title }} <select name="{{ $field }}" @if ($field === 'base_unit') required @endif><option value="">{{ $field === 'base_unit' ? 'Select unit' : 'Same as base unit' }}</option>@foreach ($units as $unit)<option value="{{ $unit->id }}">{{ $unit->code }} — {{ $unit->name }}</option>@endforeach</select></label>
        @endforeach
        <label class="block">Purchase conversion (base units per purchase unit) <input name="purchase_factor" inputmode="decimal" value="1" required></label>
        <label class="block">Sale conversion (base units per sale unit) <input name="sale_factor" inputmode="decimal" value="1" required></label>
        </fieldset><fieldset data-scz-step="tracking" class="scz-product-panel"><legend>Tracking and warranty</legend>
        <label class="block">Warranty months <input name="warranty_months" inputmode="numeric" value="0" required></label>
        <label class="block"><input type="checkbox" name="divisible" value="yes"> Allow fractional base quantities</label>
        <label class="block"><input type="checkbox" name="serial_required" value="yes"> Serial number required</label>
        <label class="block"><input type="checkbox" name="batch_tracking" value="yes"> Batch/lot tracking</label>
        </fieldset>
        @include('catalogue.product-extras', ['item' => null])
        <button @disabled(count($categories) === 0 || count($units) === 0)>Create product</button>
    </form>
</section>
@elseif ($section === 'quick')
<section id="quick-entry" class="rounded border p-4">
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
        <button @disabled(count($categories) === 0 || count($units) === 0)>Save product rows</button>
    </form>
</section>
@elseif ($section === 'import')
<section id="csv-import" class="rounded border p-4">
    <h2>Import products from CSV</h2>
    @if (session()->has('catalogue_message'))<p role="status">{{ session('catalogue_message') }}</p>@endif
    <p>Paste UTF-8 CSV exported from Excel (maximum 100 ordinary stock products). Use existing master codes; leave optional columns empty and use yes for tracking flags. Preview resolves codes; save revalidates the entire batch and rolls back on any error. No costs or stock quantities are imported.</p>
    <details><summary>Required header and example</summary><pre>name,model,category,brand,base_unit,sku,barcode,divisible,serial_required,batch_tracking
Example panel,550W,PANELS,,PCS,,,,yes,</pre><p>Replace PANELS and PCS with your actual category and unit codes. Preserve barcode leading zeros as text in Excel.</p></details>
    <form method="post" action="/management/catalogue/import-products">@csrf
        <label class="scz-cat-wide">CSV text <textarea name="csv" rows="7" maxlength="65536" required>{{ is_string(old('csv')) ? old('csv') : '' }}</textarea></label>
        <button name="mode" value="preview">Preview CSV</button><button name="mode" value="save">Import all rows</button>
    </form>
    @if (is_array(session('catalogue_preview')) && count(session('catalogue_preview')) > 0)
    <div class="scz-table-scroll"><table><thead><tr>@foreach (\Modules\Catalogue\Domain\CatalogueInput::CSV_HEADER as $column)<th scope="col">{{ $column }}</th>@endforeach</tr></thead><tbody>
        @foreach (session('catalogue_preview') as $row)<tr>@foreach (\Modules\Catalogue\Domain\CatalogueInput::CSV_HEADER as $column)<td>{{ $row[$column] }}</td>@endforeach</tr>@endforeach
    </tbody></table></div>
    @endif
</section>
@elseif ($section === 'edit')
<section class="rounded border p-4"><h2>Edit {{ $editing->sku }} — {{ $editing->name }}</h2>
<p><a href="/management/gallery?product={{ $editing->public_id }}">Open media picker — choose images, videos and primary image</a></p>
<form method="post" action="/management/catalogue/products/{{ $editing->public_id }}" class="scz-product-form" data-scz-product-form>@csrf<input type="hidden" name="version" value="{{ $editing->version }}">
@include('catalogue.form-nav', ['creating' => false])
<fieldset data-scz-step="basic" class="scz-product-panel"><legend>Basic information</legend>
<p class="scz-cat-wide">SKU, product type, units, conversion factors and tracking policy remain locked.</p>
@include('catalogue.product-fields', ['item' => $editing])
<label class="block">Warranty months <input name="warranty_months" inputmode="numeric" value="{{ $editing->warranty_months }}" required></label>
</fieldset>
@include('catalogue.product-extras', ['item' => $editing])
<button>Save descriptive changes</button>
</form></section>
@else
@foreach (['category'=>$categories,'brand'=>$brands,'unit'=>$units,'family'=>$families] as $kind => $records)
@if ($section === $kind)
<section id="master-{{ $kind }}" class="rounded border p-4"><h2>{{ ucfirst($kind) }} master data ({{ count($records) }})</h2>
    <details><summary>Existing {{ $kind }} records</summary><ul>@forelse ($records as $record)<li><details><summary>{{ $record->code }} · {{ $record->name }}</summary>
        <form method="post" action="/management/catalogue/masters/{{ $kind }}">@csrf
            <input type="hidden" name="record_id" value="{{ $record->id }}"><input type="hidden" name="expected_name" value="{{ $record->name }}">
            <label>Rename {{ $kind }} <input name="name" value="{{ $record->name }}" maxlength="120" required></label><button>Save name</button>
            <small>Code and technical type stay unchanged.</small>
        </form></details></li>@empty<li>No records yet.</li>@endforelse</ul></details>
    @if ($kind === 'unit')<form method="post" action="/management/catalogue/standard-units">@csrf<button>Add standard units</button><small>Adds Piece, Carton, Metre, Roll, Set, Pair and Job if missing. Existing units are not overwritten.</small></form>@endif
    <form method="post" action="/management/catalogue/masters/{{ $kind }}">@csrf
        <label>Code (optional) <input name="master_code" maxlength="32" placeholder="Generated from name"></label><label>Name <input name="name" maxlength="120" required></label>
        @if ($kind === 'category')<label>Technical category type <select name="category_kind">@foreach ($attributeTypes as $key => $fields)<option value="{{ $key }}">{{ ucfirst($key) }}</option>@endforeach</select></label>@endif
        <button>Add {{ $kind }}</button>
    </form>
</section>
@endif
@endforeach
@endif
</div>
@endsection
