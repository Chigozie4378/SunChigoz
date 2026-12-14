@extends('identity.layout')
@section('title', 'Purchases')
@section('content')
<h1>Purchases &amp; suppliers</h1>
<p>SCZ-08B: purchase folders, physical receiving and versioned landed costs. Recording goods or finalizing a folder does not post inventory, payments, supplier debt or accounting entries.</p>
@if (session()->has('purchase_message'))<p class="scz-cat-message" role="status">{{ session('purchase_message') }}</p>@endif
<nav class="scz-cat-actions"><a href="/management/purchases#purchase-entry">New purchase draft</a><a href="#purchase-groups">Purchase folders</a><a href="#purchase-history">Draft history</a><a href="#supplier-list">Suppliers</a><a href="/management/purchases/pricing">Purchase account &amp; pricing</a><a href="/management/catalogue">Product catalogue</a></nav>
<section id="purchase-groups" class="rounded border p-4 scz-media-selected"><h2>Consignment groups — current branch</h2>
<p>Create one group for a vehicle or shared delivery. Select that group for each supplier invoice. Finalize the receiving record after every non-cancelled invoice is verified and physically checked. No stock or financial posting yet.</p>
<form method="post" action="/management/purchases/groups">@csrf
<input type="hidden" name="request_key" value="{{ $groupKey }}">
<label>Vehicle / consignment description <input name="vehicle" maxlength="120" required></label>
@include('shared.date-field', ['field' => 'arrival_date', 'label' => 'Arrival date', 'value' => '', 'required' => true])
<label>Receiving warehouse <select name="warehouse" required><option value="">Select warehouse</option>@foreach ($warehouses as $warehouse)<option value="{{ $warehouse->id }}" @selected(count($warehouses) === 1)>{{ $warehouse->name }} ({{ $warehouse->code }})</option>@endforeach</select></label>
<button>Create purchase group</button></form>
@if ($groups->isNotEmpty())
<div class="scz-purchase-folders" aria-label="Purchase folders">
@foreach ($groups as $group)
<a class="scz-purchase-folder" href="/management/purchases?group_filter={{ $group->public_id }}#purchase-history" @if ($groupFilter === $group->public_id) aria-current="page" @endif>
<svg viewBox="0 0 24 24" width="32" height="32" fill="none" stroke="currentColor" stroke-width="1.6" aria-hidden="true"><path d="M3 7V5a2 2 0 0 1 2-2h4l3 3h7a2 2 0 0 1 2 2v11a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2Z"/><path d="M3 9h18"/></svg>
<strong>{{ $group->vehicle }}</strong><span>{{ $group->arrival_date }} · {{ $groupCounts[$group->id] ?? 0 }} receipts</span><small>{{ ucfirst($group->status) }} · Folder {{ substr($group->public_id, 0, 8) }}</small>
</a>
@endforeach
</div>@endif
@if ($activeGroup !== null)
<section id="purchase-expenses" class="scz-folder-banner" aria-labelledby="purchase-expense-heading"><div><h3 id="purchase-expense-heading">Shared expenses — {{ $activeGroup->vehicle }}</h3><p>Expense inputs for later landed-cost allocation. These do not post payments or stock.</p>
@foreach ($expenses as $expense)<p>{{ ucfirst($expense->kind) }} · {{ $expense->description }} · ₦{{ $expense->amount }}</p>@endforeach
<p>Total shared expenses: <strong>{{ $expenseTotal === null ? 'Review total' : '₦'.$expenseTotal }}</strong></p></div>
@if ($activeGroup->status !== 'finalized')<form method="post" action="/management/purchases/groups/{{ $activeGroup->public_id }}/expenses">@csrf
<input type="hidden" name="request_key" value="{{ $expenseKey }}"><label>Type <select name="kind"><option value="transport">Transport</option><option value="other">Other expense</option></select></label>
<label>Description <input name="description" required maxlength="240"></label><label>Amount (₦) <input name="amount" inputmode="decimal" required maxlength="20"></label>
<p>Record actual expense once. Corrections require a later controlled reversal workflow; review before saving.</p><button>Add expense</button></form>@endif
<div><h3>Folder status: {{ ucfirst($activeGroup->status) }}</h3>
@if ($activeGroup->status === 'finalized')
<form method="post" action="/management/purchases/groups/{{ $activeGroup->public_id }}/reopen">@csrf
<input type="hidden" name="version" value="{{ $activeGroup->version }}"><label>Reason for adding omitted invoices <input name="reason" maxlength="240" required></label>
<label><input type="checkbox" name="confirm" value="yes" required> Keep previous invoices and receiving records locked</label><button>Reopen folder</button></form>
@else
<form method="post" action="/management/purchases/groups/{{ $activeGroup->public_id }}/finalize">@csrf
<input type="hidden" name="version" value="{{ $activeGroup->version }}"><label>Finalization note (optional) <input name="reason" maxlength="240"></label>
<label><input type="checkbox" name="confirm" value="yes" required> All invoices and shared expenses reviewed</label><button>Finalize folder (no posting)</button></form>
@endif
</div></section>
<section class="scz-cost-preview" id="purchase-cost-preview" aria-labelledby="cost-preview-heading">
<h3 id="cost-preview-heading">Landed cost preview — folder version {{ $landedPreview['version'] }}</h3>
<p>Net purchase-value allocation (DEC-148). Preview only; no inventory valuation, price changes, supplier debt or accounting posting. Recorded expenses are assumed eligible for this provisional calculation.</p>
@if ($landedPreview['error'] !== '')<p role="status">{{ $landedPreview['error'] }}</p>
@else
<p>Net invoice value: <strong>₦{{ $landedPreview['net'] }}</strong> · Shared expenses: <strong>₦{{ $expenseTotal }}</strong> · Total landed value: <strong>₦{{ $landedPreview['landed'] }}</strong></p>
<div class="scz-table-scroll"><table><thead><tr><th>Supplier / invoice</th><th>Product</th><th>Purchased price / purchase unit</th><th>Accepted base qty</th><th>Net line value</th><th>Allocated expense</th><th>Landed line value</th><th>Proposed cost / base unit</th></tr></thead><tbody>
@foreach ($landedPreview['rows'] as $cost)<tr><td>{{ $cost['supplier'] }}<br>{{ $cost['reference'] }}</td><td>{{ $cost['product'] }}<br><small>{{ $cost['sku'] }}</small></td><td>₦{{ $cost['purchase_price'] }} / {{ $cost['purchase_unit'] }}</td><td>{{ $cost['base_qty'] }}</td><td>₦{{ $cost['net'] }}</td><td>₦{{ $cost['expense'] }}</td><td>₦{{ $cost['landed'] }}</td><td>₦{{ $cost['base_cost'] }}</td></tr>@endforeach
</tbody></table></div>
@if (!$costVersions->contains('group_version', $activeGroup->version))
<form method="post" action="/management/purchases/groups/{{ $activeGroup->public_id }}/cost-version">@csrf
<input type="hidden" name="version" value="{{ $activeGroup->version }}">
<label>Review note <input name="reason" required maxlength="240"></label>
<label><input type="checkbox" name="confirm" value="yes" required> Confirm all recorded shared expenses are directly attributable and eligible for this provisional calculation; tax and supplier differences have been reviewed.</label>
<button>Save immutable cost version</button></form>
@else <p role="status">A cost record has already been saved for this folder version.</p>@endif
@endif
@if ($costVersions->isNotEmpty())
<h3>Saved cost versions</h3>
<div class="scz-table-scroll"><table><thead><tr><th>Folder version</th><th>Net value</th><th>Expenses</th><th>Landed value</th><th>Review note</th></tr></thead><tbody>
@foreach ($costVersions as $saved)<tr><td>{{ $saved->group_version }}</td><td>₦{{ $saved->net_amount }}</td><td>₦{{ $saved->expense_amount }}</td><td>₦{{ $saved->landed_amount }}</td><td>{{ $saved->reason }}</td></tr>@endforeach
</tbody></table></div><a href="/management/purchases/pricing">Open purchase account and recorded cost lines</a>
@endif
</section>
@endif
</section>
<section id="purchase-entry" class="rounded border p-4 scz-media-selected scz-purchase-entry"><h2>{{ $editing ? 'Edit purchase draft' : 'New purchase draft' }}</h2>
@if ($suppliers->isEmpty())<p>Register your first supplier below before creating a draft.</p>@else
<form method="post" action="/management/purchases/drafts{{ $editing ? '/'.$selected->public_id : '' }}" data-scz-purchase-grid>@csrf
<input type="hidden" name="request_key" value="{{ $requestKey }}">
@if ($editing)<input type="hidden" name="version" value="{{ $entry['version'] }}"><a href="/management/purchases#purchase-entry">New draft instead</a>@endif
<label>Consignment group <select name="group"><option value="">Standalone invoice (no group)</option>@foreach ($groups as $group)<option value="{{ $group->public_id }}" @selected($entry['group'] === $group->public_id) @disabled($group->status === 'finalized' && $entry['group'] !== $group->public_id)>{{ $group->arrival_date }} — {{ $group->vehicle }} — {{ substr($group->public_id, 0, 8) }}</option>@endforeach</select></label>
<label>Supplier <select name="supplier" required><option value="">Select supplier</option>@foreach ($suppliers as $supplier)<option value="{{ $supplier->public_id }}" @selected($entrySupplier === $supplier->public_id)>{{ $supplier->name }}</option>@endforeach</select></label>
<label>Supplier invoice/reference (optional) <input name="reference" maxlength="100" value="{{ $entryReference }}"></label>
@include('shared.date-field', ['field' => 'invoice_date', 'label' => 'Supplier invoice date (if known)', 'value' => $entry['invoice_date'], 'required' => false])
<label>Invoice discount (₦) <input name="discount_amount" data-scz-discount maxlength="20" inputmode="decimal" value="{{ $entry['discount_amount'] }}" placeholder="0.00"></label>
<label>Additional invoice tax (₦) <input name="tax_amount" data-scz-tax maxlength="20" inputmode="decimal" value="{{ $entry['tax_amount'] }}" placeholder="0.00"></label>
<p>Type a product name, optionally model and manufacturer/brand. Exact name identities are resolved on save; select a specific suggestion (its product name stays visible) for ambiguous variants, or open More details to create a new product. Blank model/brand mean unspecified. Use all four arrow keys to move between cells (Ctrl + arrows for text editing; use Up/Down and Enter inside an open suggestion menu; Escape returns to grid navigation). Quantities and prices use the configured purchase unit. Up to 250 rows; draft only.</p>
<div class="scz-table-scroll"><table class="scz-purchase-grid scz-purchase-identity-grid"><thead><tr><th scope="col">#</th><th scope="col">Product name</th><th scope="col">Model (optional)</th><th scope="col">Manufacturer / brand (optional)</th><th scope="col">Quantity</th><th scope="col">Purchased price (₦)</th><th scope="col">Amount (₦)</th><th scope="col">Actions</th></tr></thead><tbody data-scz-purchase-rows>
@for ($i = 0; $i < $entryRowCount; $i++)
@include('purchases.entry-row', ['rowIndex' => $i, 'rowData' => $entryRows[$i] ?? [], 'rowTemplate' => false])
@endfor
</tbody></table></div>
<template data-scz-row-template>@include('purchases.entry-row', ['rowIndex' => 0, 'rowData' => [], 'rowTemplate' => true])</template>
<input type="hidden" name="identity_hints" data-scz-identity-hints>
<noscript><p>Enable JavaScript to safely select products and save the purchase grid.</p></noscript>
<div class="scz-cat-actions"><button type="button" data-scz-add-row hidden>Add row</button><button type="button" data-scz-add-ten hidden>Add 10 rows</button><span data-scz-row-display>{{ $entryRowCount }} rows</span></div>
<p>Billed subtotal: <strong data-scz-purchase-subtotal>—</strong> <span data-scz-subtotal-warning></span></p><p>Invoice grand total: <strong data-scz-purchase-grand>—</strong> <span data-scz-grand-warning role="status"></span></p>
<input type="hidden" name="row_count" value="{{ $entryRowCount }}" data-scz-row-count>
<p data-scz-purchase-status role="status" aria-live="polite"></p><button data-scz-save-purchase disabled>{{ $editing ? 'Save draft changes' : 'Save draft only' }}</button>
</form>@endif
@if ($productCreation !== null)
@include('purchases.inline-product')
@endif
</section>
<section id="purchase-history" class="rounded border p-4 scz-media-selected"><h2>Draft history — current branch</h2>
@if ($groupFilter !== '')<div class="scz-folder-banner"><strong>Folder: {{ $groups->firstWhere('public_id', $groupFilter)?->vehicle ?? 'Unavailable folder' }}</strong>@if ($activeGroup !== null && $activeGroup->status !== 'finalized')<a href="/management/purchases?group_filter={{ $groupFilter }}#purchase-entry">Add invoice to folder</a>@endif<a href="/management/purchases#purchase-groups">All folders</a></div>@endif
<form method="get" action="/management/purchases"><label>Supplier history <select name="supplier_filter"><option value="">All suppliers</option>@foreach ($suppliers as $supplier)<option value="{{ $supplier->public_id }}" @selected($supplierFilter === $supplier->public_id)>{{ $supplier->name }}</option>@endforeach</select></label><label>Consignment history <select name="group_filter"><option value="">All groups</option>@foreach ($groups as $group)<option value="{{ $group->public_id }}" @selected($groupFilter === $group->public_id)>{{ $group->arrival_date }} — {{ $group->vehicle }}</option>@endforeach</select></label><button>Filter history</button> <a href="/management/purchases#purchase-history">Clear</a></form>
<div class="scz-table-scroll"><table class="scz-purchase-grid"><thead><tr><th>Reference</th><th>Invoice date</th><th>Group</th><th>Supplier snapshot</th><th>Status</th></tr></thead><tbody>
@forelse ($drafts as $draft)<tr><td><a href="/management/purchases?draft={{ $draft->public_id }}&amp;supplier_filter={{ $supplierFilter }}&amp;group_filter={{ $groupFilter }}#purchase-history">{{ $draft->reference ?? 'SCZ-'.$draft->public_id }}</a></td><td>{{ $draft->invoice_date ?? '—' }}</td><td>{{ $groups->firstWhere('id', $draft->group_id)?->vehicle ?? 'Standalone' }}</td><td>{{ $draft->supplier_name }}</td><td>{{ ucfirst($draft->status) }}</td></tr>@empty<tr><td colspan="5">No purchase drafts yet.</td></tr>@endforelse
</tbody></table></div>
<div class="scz-cat-page">Page {{ $drafts->currentPage() }} of {{ $drafts->lastPage() }} @if ($drafts->previousPageUrl())<a href="{{ $drafts->previousPageUrl() }}">Previous</a>@endif @if ($drafts->nextPageUrl())<a href="{{ $drafts->nextPageUrl() }}">Next</a>@endif</div>
@if ($selected)<h3>{{ $selected->reference ?? 'SCZ-'.$selected->public_id }} — {{ $selected->supplier_name }}</h3>
<p>Consignment: {{ $groups->firstWhere('id', $selected->group_id)?->vehicle ?? 'Standalone' }} · Invoice date: {{ $selected->invoice_date ?? 'Not recorded' }}</p>
<p>Internal receipt ID: {{ $selected->public_id }} · {{ ucfirst(str_replace('_', ' ', $selected->status)) }} · Version {{ $selected->version }}</p>
@if ($receiptReview !== null)<div class="scz-folder-banner"><strong>{{ $receiptReview->outcome === 'supplier_error' ? 'Confirmed supplier discrepancy' : 'Physical invoice verified' }}</strong><span>Calculated: ₦{{ $receiptReview->calculated_total }} · Physical: ₦{{ $receiptReview->physical_total }}</span>@if ($receiptReview->reason)<span>{{ $receiptReview->reason }}</span>@endif<p>Locked for invoice review; no stock or financial posting.</p></div>@endif
@if ($selected->status === 'draft' && $grandTotal !== null)
<details class="scz-purchase-specs"><summary>Verify physical supplier invoice</summary><p>Calculated invoice total: ₦{{ $grandTotal }}. Review against the physical invoice. Verification locks this receipt; Director correction workflow is not yet available.</p>
<form method="post" action="/management/purchases/drafts/{{ $selected->public_id }}/verify">@csrf
<input type="hidden" name="version" value="{{ $selected->version }}"><label>Physical invoice total (₦) <input name="physical_total" inputmode="decimal" maxlength="20" required></label>
<label><input type="checkbox" name="supplier_error" value="yes"> I cross-checked the items and confirm any difference is a supplier error</label><label>Supplier error explanation <input name="reason" maxlength="240"></label>
<label><input type="checkbox" name="confirm" value="yes" required> Confirm verification and lock invoice</label><button>Verify and lock receipt</button></form></details>
@endif
@if ($selected->status === 'draft')<a href="/management/purchases?draft={{ $selected->public_id }}&amp;edit=1#purchase-entry">Edit this draft</a>
<form method="post" action="/management/purchases/drafts/{{ $selected->public_id }}/cancel">@csrf<input type="hidden" name="version" value="{{ $selected->version }}"><label>Cancellation reason <input name="reason" required maxlength="240"></label><button>Cancel draft (retain history)</button></form>@endif<p>Server-calculated billed subtotal (before tax, discounts or landed costs): <strong>{{ $subtotal === null ? 'Outside supported range; review draft' : '₦'.$subtotal }}</strong></p><p>Discount: ₦{{ $selected->discount_amount }} · Additional tax: ₦{{ $selected->tax_amount }} · Grand total: <strong>{{ $grandTotal === null ? 'Review draft' : '₦'.$grandTotal }}</strong></p>
<div class="scz-table-scroll"><table class="scz-purchase-grid"><thead><tr><th>SKU</th><th>Product</th><th>Unit</th><th>Billed qty</th><th>Base qty</th><th>Unit cost (₦)</th><th>Billed amount (₦)</th></tr></thead><tbody>@foreach ($lines as $line)<tr><td>{{ $line->sku }}</td><td>{{ $line->product_name }}</td><td>{{ $line->unit_code }}</td><td>{{ $line->billed_qty }}</td><td>{{ $line->base_qty }}</td><td>{{ $line->unit_cost }}</td><td>{{ $line->billed_amount }}</td></tr>@endforeach</tbody></table></div>
@include('purchases.receiving')
@endif
</section>
<section id="supplier-list" class="rounded border p-4 scz-media-selected"><h2>Suppliers</h2>
<h3>Register a supplier</h3><form method="post" action="/management/purchases/suppliers">@csrf
@include('purchases.supplier-fields', ['supplier' => null])<button>Add supplier</button></form>
@foreach ($suppliers as $supplier)<details class="scz-media-rename"><summary>{{ $supplier->name }}</summary><form method="post" action="/management/purchases/suppliers/{{ $supplier->public_id }}">@csrf<input type="hidden" name="version" value="{{ $supplier->version }}">@include('purchases.supplier-fields', ['supplier' => $supplier])<button>Save supplier details</button></form></details>@endforeach
</section>
@endsection
