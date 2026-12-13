@extends('identity.layout')
@section('title', 'Purchases')
@section('content')
<h1>Purchases &amp; suppliers</h1>
<p>SCZ-07B.2: consignment groups, billed invoice drafts and supplier history. These drafts do not receive stock, establish supplier debt, pay money or post accounting entries.</p>
@if (session()->has('purchase_message'))<p class="scz-cat-message" role="status">{{ session('purchase_message') }}</p>@endif
<nav class="scz-cat-actions"><a href="/management/purchases#purchase-entry">New purchase draft</a><a href="#purchase-groups">Purchase groups</a><a href="#purchase-history">Draft history</a><a href="#supplier-list">Suppliers</a><a href="/management/catalogue">Product catalogue</a></nav>
<section id="purchase-groups" class="rounded border p-4 scz-media-selected"><h2>Consignment groups — current branch</h2>
<p>Create one group for a vehicle or shared delivery. Select that group for each supplier invoice. No group is finalized or posted in this phase.</p>
<form method="post" action="/management/purchases/groups">@csrf
<input type="hidden" name="request_key" value="{{ $groupKey }}">
<label>Vehicle / consignment description <input name="vehicle" maxlength="120" required></label>
@include('shared.date-field', ['field' => 'arrival_date', 'label' => 'Arrival date', 'value' => '', 'required' => true])
<label>Receiving warehouse <select name="warehouse" required><option value="">Select warehouse</option>@foreach ($warehouses as $warehouse)<option value="{{ $warehouse->id }}" @selected(count($warehouses) === 1)>{{ $warehouse->name }} ({{ $warehouse->code }})</option>@endforeach</select></label>
<button>Create purchase group</button></form>
@if ($groups->isNotEmpty())<div class="scz-table-scroll"><table><thead><tr><th>Group ID</th><th>Vehicle / consignment</th><th>Arrival</th></tr></thead><tbody>@foreach ($groups as $group)<tr><td><a href="/management/purchases?group_filter={{ $group->public_id }}#purchase-history">{{ substr($group->public_id, 0, 12) }} — view invoices</a></td><td>{{ $group->vehicle }}</td><td>{{ $group->arrival_date }}</td></tr>@endforeach</tbody></table></div>@endif
</section>
<section id="purchase-entry" class="rounded border p-4 scz-media-selected scz-purchase-entry"><h2>{{ $editing ? 'Edit purchase draft' : 'New purchase draft' }}</h2>
@if ($suppliers->isEmpty())<p>Register your first supplier below before creating a draft.</p>@else
<form method="post" action="/management/purchases/drafts{{ $editing ? '/'.$selected->public_id : '' }}" data-scz-purchase-grid>@csrf
<input type="hidden" name="request_key" value="{{ $requestKey }}">
@if ($editing)<input type="hidden" name="version" value="{{ $entry['version'] }}"><a href="/management/purchases#purchase-entry">New draft instead</a>@endif
<label>Consignment group <select name="group"><option value="">Standalone invoice (no group)</option>@foreach ($groups as $group)<option value="{{ $group->public_id }}" @selected($entry['group'] === $group->public_id)>{{ $group->arrival_date }} — {{ $group->vehicle }} — {{ substr($group->public_id, 0, 8) }}</option>@endforeach</select></label>
<label>Supplier <select name="supplier" required><option value="">Select supplier</option>@foreach ($suppliers as $supplier)<option value="{{ $supplier->public_id }}" @selected($entrySupplier === $supplier->public_id)>{{ $supplier->name }}</option>@endforeach</select></label>
<label>Supplier invoice/reference (optional) <input name="reference" maxlength="100" value="{{ $entryReference }}"></label>
@include('shared.date-field', ['field' => 'invoice_date', 'label' => 'Supplier invoice date (if known)', 'value' => $entry['invoice_date'], 'required' => false])
<label>Invoice discount (₦) <input name="discount_amount" data-scz-discount maxlength="20" inputmode="decimal" value="{{ $entry['discount_amount'] }}" placeholder="0.00"></label>
<label>Additional invoice tax (₦) <input name="tax_amount" data-scz-tax maxlength="20" inputmode="decimal" value="{{ $entry['tax_amount'] }}" placeholder="0.00"></label>
<p>Enter or search by SKU, barcode, name, model or brand, then select the exact SKU. Quantities and costs are in the configured purchase unit. Add rows as needed (up to 250). Enter moves down quantity and cost columns; Alt + arrow keys move between cells. Blank rows are ignored. Enter the actual invoice discount and additional tax amounts. Do not add tax again when already included in unit costs. Landed costs are excluded.</p>
<div class="scz-table-scroll"><table class="scz-purchase-grid"><thead><tr><th scope="col">#</th><th scope="col">Product / SKU</th><th scope="col">Billed quantity</th><th scope="col">Unit cost (₦)</th><th scope="col">Amount (₦)</th><th scope="col">Action</th></tr></thead><tbody data-scz-purchase-rows>
@for ($i = 0; $i < $entryRowCount; $i++)
<tr data-scz-purchase-row><th scope="row">{{ $i + 1 }}</th><td><input data-scz-purchase-field="identifier" name="rows[{{ $i }}][identifier]" value="{{ $entryRows[$i]['identifier'] ?? '' }}" aria-label="Product row {{ $i + 1 }}" maxlength="120" autocomplete="off" data-scz-product-lookup list="purchase-products-{{ $i }}"><datalist id="purchase-products-{{ $i }}"></datalist></td><td><input data-scz-purchase-field="quantity" name="rows[{{ $i }}][quantity]" value="{{ $entryRows[$i]['quantity'] ?? '' }}" aria-label="Billed quantity row {{ $i + 1 }}" maxlength="20" inputmode="decimal"></td><td><input data-scz-purchase-field="cost" name="rows[{{ $i }}][cost]" value="{{ $entryRows[$i]['cost'] ?? '' }}" aria-label="Unit cost row {{ $i + 1 }}" maxlength="20" inputmode="decimal"></td><td data-scz-line-amount>—</td><td>@if ($productCreation !== null)<button type="button" data-scz-create-product hidden>New product</button>@endif <button type="button" data-scz-remove-row hidden>Remove</button></td></tr>
@endfor
</tbody></table></div>
<template data-scz-row-template><tr data-scz-purchase-row><th scope="row"></th><td><input data-scz-purchase-field="identifier" maxlength="120" autocomplete="off" data-scz-product-lookup><datalist></datalist></td><td><input data-scz-purchase-field="quantity" maxlength="20" inputmode="decimal"></td><td><input data-scz-purchase-field="cost" maxlength="20" inputmode="decimal"></td><td data-scz-line-amount>—</td><td>@if ($productCreation !== null)<button type="button" data-scz-create-product hidden>New product</button>@endif <button type="button" data-scz-remove-row>Remove</button></td></tr></template>
<div class="scz-cat-actions"><button type="button" data-scz-add-row hidden>Add row</button><button type="button" data-scz-add-ten hidden>Add 10 rows</button><span data-scz-row-display>{{ $entryRowCount }} rows</span></div>
<p>Billed subtotal: <strong data-scz-purchase-subtotal>—</strong> <span data-scz-subtotal-warning></span></p><p>Invoice grand total: <strong data-scz-purchase-grand>—</strong> <span data-scz-grand-warning role="status"></span></p>
<input type="hidden" name="row_count" value="{{ $entryRowCount }}" data-scz-row-count>
<p data-scz-purchase-status role="status" aria-live="polite"></p><button>{{ $editing ? 'Save draft changes' : 'Save draft only' }}</button>
</form>@endif
@if ($productCreation !== null)
@include('purchases.inline-product')
@endif
</section>
<section id="purchase-history" class="rounded border p-4 scz-media-selected"><h2>Draft history — current branch</h2>
<form method="get" action="/management/purchases"><label>Supplier history <select name="supplier_filter"><option value="">All suppliers</option>@foreach ($suppliers as $supplier)<option value="{{ $supplier->public_id }}" @selected($supplierFilter === $supplier->public_id)>{{ $supplier->name }}</option>@endforeach</select></label><label>Consignment history <select name="group_filter"><option value="">All groups</option>@foreach ($groups as $group)<option value="{{ $group->public_id }}" @selected($groupFilter === $group->public_id)>{{ $group->arrival_date }} — {{ $group->vehicle }}</option>@endforeach</select></label><button>Filter history</button> <a href="/management/purchases#purchase-history">Clear</a></form>
<div class="scz-table-scroll"><table class="scz-purchase-grid"><thead><tr><th>Reference</th><th>Invoice date</th><th>Group</th><th>Supplier snapshot</th><th>Status</th></tr></thead><tbody>
@forelse ($drafts as $draft)<tr><td><a href="/management/purchases?draft={{ $draft->public_id }}&amp;supplier_filter={{ $supplierFilter }}&amp;group_filter={{ $groupFilter }}#purchase-history">{{ $draft->reference ?? 'SCZ-'.$draft->public_id }}</a></td><td>{{ $draft->invoice_date ?? '—' }}</td><td>{{ $groups->firstWhere('id', $draft->group_id)?->vehicle ?? 'Standalone' }}</td><td>{{ $draft->supplier_name }}</td><td>{{ ucfirst($draft->status) }}</td></tr>@empty<tr><td colspan="5">No purchase drafts yet.</td></tr>@endforelse
</tbody></table></div>
<div class="scz-cat-page">Page {{ $drafts->currentPage() }} of {{ $drafts->lastPage() }} @if ($drafts->previousPageUrl())<a href="{{ $drafts->previousPageUrl() }}">Previous</a>@endif @if ($drafts->nextPageUrl())<a href="{{ $drafts->nextPageUrl() }}">Next</a>@endif</div>
@if ($selected)<h3>{{ $selected->reference ?? 'SCZ-'.$selected->public_id }} — {{ $selected->supplier_name }}</h3>
<p>Consignment: {{ $groups->firstWhere('id', $selected->group_id)?->vehicle ?? 'Standalone' }} · Invoice date: {{ $selected->invoice_date ?? 'Not recorded' }}</p>
<p>Internal receipt ID: {{ $selected->public_id }} · {{ ucfirst($selected->status) }} · Version {{ $selected->version }}</p>
@if ($selected->status === 'draft')<a href="/management/purchases?draft={{ $selected->public_id }}&amp;edit=1#purchase-entry">Edit this draft</a>
<form method="post" action="/management/purchases/drafts/{{ $selected->public_id }}/cancel">@csrf<input type="hidden" name="version" value="{{ $selected->version }}"><label>Cancellation reason <input name="reason" required maxlength="240"></label><button>Cancel draft (retain history)</button></form>@endif<p>Server-calculated billed subtotal (before tax, discounts or landed costs): <strong>{{ $subtotal === null ? 'Outside supported range; review draft' : '₦'.$subtotal }}</strong></p><p>Discount: ₦{{ $selected->discount_amount }} · Additional tax: ₦{{ $selected->tax_amount }} · Grand total: <strong>{{ $grandTotal === null ? 'Review draft' : '₦'.$grandTotal }}</strong></p>
<div class="scz-table-scroll"><table class="scz-purchase-grid"><thead><tr><th>SKU</th><th>Product</th><th>Unit</th><th>Billed qty</th><th>Base qty</th><th>Unit cost (₦)</th><th>Billed amount (₦)</th></tr></thead><tbody>@foreach ($lines as $line)<tr><td>{{ $line->sku }}</td><td>{{ $line->product_name }}</td><td>{{ $line->unit_code }}</td><td>{{ $line->billed_qty }}</td><td>{{ $line->base_qty }}</td><td>{{ $line->unit_cost }}</td><td>{{ $line->billed_amount }}</td></tr>@endforeach</tbody></table></div>
@endif
</section>
<section id="supplier-list" class="rounded border p-4 scz-media-selected"><h2>Suppliers</h2>
<h3>Register a supplier</h3><form method="post" action="/management/purchases/suppliers">@csrf
@include('purchases.supplier-fields', ['supplier' => null])<button>Add supplier</button></form>
@foreach ($suppliers as $supplier)<details class="scz-media-rename"><summary>{{ $supplier->name }}</summary><form method="post" action="/management/purchases/suppliers/{{ $supplier->public_id }}">@csrf<input type="hidden" name="version" value="{{ $supplier->version }}">@include('purchases.supplier-fields', ['supplier' => $supplier])<button>Save supplier details</button></form></details>@endforeach
</section>
@endsection
