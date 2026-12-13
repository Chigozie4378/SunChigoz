@extends('identity.layout')
@section('title', 'Purchases')
@section('content')
<h1>Purchases &amp; suppliers</h1>
<p>SCZ-07B.1: expandable billed invoice drafts and supplier history. These drafts do not receive stock, establish supplier debt, pay money or post accounting entries.</p>
@if (session()->has('purchase_message'))<p class="scz-cat-message" role="status">{{ session('purchase_message') }}</p>@endif
<nav class="scz-cat-actions"><a href="#purchase-entry">New purchase draft</a><a href="#purchase-history">Draft history</a><a href="#supplier-list">Suppliers</a><a href="/management/catalogue">Product catalogue</a></nav>
<section id="purchase-entry" class="rounded border p-4 scz-media-selected scz-purchase-entry"><h2>New purchase draft</h2>
@if ($suppliers->isEmpty())<p>Register your first supplier below before creating a draft.</p>@else
<form method="post" action="/management/purchases/drafts" data-scz-purchase-grid>@csrf
<input type="hidden" name="request_key" value="{{ $requestKey }}">
<label>Supplier <select name="supplier" required><option value="">Select supplier</option>@foreach ($suppliers as $supplier)<option value="{{ $supplier->public_id }}" @selected($entrySupplier === $supplier->public_id)>{{ $supplier->name }}</option>@endforeach</select></label>
<label>Supplier invoice/reference <input name="reference" maxlength="100" value="{{ $entryReference }}" required></label>
<p>Enter or search by SKU, barcode, name, model or brand, then select the exact SKU. Quantities and costs are in the configured purchase unit. Add rows as needed (up to 250). Enter moves down quantity and cost columns; Alt + arrow keys move between cells. Blank rows are ignored. Subtotal excludes discounts, tax and landed costs.</p>
<div class="scz-table-scroll"><table class="scz-purchase-grid"><thead><tr><th scope="col">#</th><th scope="col">Product / SKU</th><th scope="col">Billed quantity</th><th scope="col">Unit cost (₦)</th><th scope="col">Amount (₦)</th><th scope="col">Action</th></tr></thead><tbody data-scz-purchase-rows>
@for ($i = 0; $i < $entryRowCount; $i++)
<tr data-scz-purchase-row><th scope="row">{{ $i + 1 }}</th><td><input data-scz-purchase-field="identifier" name="rows[{{ $i }}][identifier]" value="{{ $entryRows[$i]['identifier'] ?? '' }}" aria-label="Product row {{ $i + 1 }}" maxlength="120" autocomplete="off" data-scz-product-lookup list="purchase-products-{{ $i }}"><datalist id="purchase-products-{{ $i }}"></datalist></td><td><input data-scz-purchase-field="quantity" name="rows[{{ $i }}][quantity]" value="{{ $entryRows[$i]['quantity'] ?? '' }}" aria-label="Billed quantity row {{ $i + 1 }}" maxlength="20" inputmode="decimal"></td><td><input data-scz-purchase-field="cost" name="rows[{{ $i }}][cost]" value="{{ $entryRows[$i]['cost'] ?? '' }}" aria-label="Unit cost row {{ $i + 1 }}" maxlength="20" inputmode="decimal"></td><td data-scz-line-amount>—</td><td><button type="button" data-scz-remove-row hidden>Remove</button></td></tr>
@endfor
</tbody></table></div>
<template data-scz-row-template><tr data-scz-purchase-row><th scope="row"></th><td><input data-scz-purchase-field="identifier" maxlength="120" autocomplete="off" data-scz-product-lookup><datalist></datalist></td><td><input data-scz-purchase-field="quantity" maxlength="20" inputmode="decimal"></td><td><input data-scz-purchase-field="cost" maxlength="20" inputmode="decimal"></td><td data-scz-line-amount>—</td><td><button type="button" data-scz-remove-row>Remove</button></td></tr></template>
<div class="scz-cat-actions"><button type="button" data-scz-add-row hidden>Add row</button><button type="button" data-scz-add-ten hidden>Add 10 rows</button><span data-scz-row-display>{{ $entryRowCount }} rows</span></div>
<p>Draft subtotal: <strong data-scz-purchase-subtotal>—</strong> <span data-scz-subtotal-warning></span></p>
<input type="hidden" name="row_count" value="{{ $entryRowCount }}" data-scz-row-count>
<p data-scz-purchase-status role="status" aria-live="polite"></p><button>Save draft only</button>
</form>@endif
</section>
<section id="purchase-history" class="rounded border p-4 scz-media-selected"><h2>Draft history — current branch</h2>
<form method="get" action="/management/purchases"><label>Supplier history <select name="supplier_filter"><option value="">All suppliers</option>@foreach ($suppliers as $supplier)<option value="{{ $supplier->public_id }}" @selected($supplierFilter === $supplier->public_id)>{{ $supplier->name }}</option>@endforeach</select></label><button>Filter history</button> <a href="/management/purchases#purchase-history">Clear</a></form>
<div class="scz-table-scroll"><table class="scz-purchase-grid"><thead><tr><th>Reference</th><th>Supplier snapshot</th><th>Status</th></tr></thead><tbody>
@forelse ($drafts as $draft)<tr><td><a href="/management/purchases?draft={{ $draft->public_id }}&amp;supplier_filter={{ $supplierFilter }}#purchase-history">{{ $draft->reference }}</a></td><td>{{ $draft->supplier_name }}</td><td>Draft only</td></tr>@empty<tr><td colspan="3">No purchase drafts yet.</td></tr>@endforelse
</tbody></table></div>
<div class="scz-cat-page">Page {{ $drafts->currentPage() }} of {{ $drafts->lastPage() }} @if ($drafts->previousPageUrl())<a href="{{ $drafts->previousPageUrl() }}">Previous</a>@endif @if ($drafts->nextPageUrl())<a href="{{ $drafts->nextPageUrl() }}">Next</a>@endif</div>
@if ($selected)<h3>{{ $selected->reference }} — {{ $selected->supplier_name }}</h3><p>Server-calculated billed subtotal (before tax, discounts or landed costs): <strong>{{ $subtotal === null ? 'Outside supported range; review draft' : '₦'.$subtotal }}</strong></p>
<div class="scz-table-scroll"><table class="scz-purchase-grid"><thead><tr><th>SKU</th><th>Product</th><th>Unit</th><th>Billed qty</th><th>Base qty</th><th>Unit cost (₦)</th><th>Billed amount (₦)</th></tr></thead><tbody>@foreach ($lines as $line)<tr><td>{{ $line->sku }}</td><td>{{ $line->product_name }}</td><td>{{ $line->unit_code }}</td><td>{{ $line->billed_qty }}</td><td>{{ $line->base_qty }}</td><td>{{ $line->unit_cost }}</td><td>{{ $line->billed_amount }}</td></tr>@endforeach</tbody></table></div>
@endif
</section>
<section id="supplier-list" class="rounded border p-4 scz-media-selected"><h2>Suppliers</h2>
<h3>Register a supplier</h3><form method="post" action="/management/purchases/suppliers">@csrf
@include('purchases.supplier-fields', ['supplier' => null])<button>Add supplier</button></form>
@foreach ($suppliers as $supplier)<details class="scz-media-rename"><summary>{{ $supplier->name }}</summary><form method="post" action="/management/purchases/suppliers/{{ $supplier->public_id }}">@csrf<input type="hidden" name="version" value="{{ $supplier->version }}">@include('purchases.supplier-fields', ['supplier' => $supplier])<button>Save supplier details</button></form></details>@endforeach
</section>
@endsection
