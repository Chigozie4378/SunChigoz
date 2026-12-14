@if (in_array($selected->status, ['verified', 'supplier_error'], true))
<section id="purchase-receiving" class="scz-purchase-receiving">
<h3>Physical goods receiving</h3>
@if ($receiving !== null)
<p class="scz-cat-message">Receiving recorded and locked. Accepted goods are not posted to stock yet. Warehouse: {{ collect($warehouses)->firstWhere('id', $receiving->warehouse_id)?->name ?? $receiving->warehouse_id }}</p>
<div class="scz-table-scroll"><table class="scz-purchase-grid"><thead><tr><th>Product</th><th>Accepted</th><th>Damaged</th><th>Missing</th><th>Explanation</th></tr></thead><tbody>
@foreach ($lines as $line)@php($receivedLine = $receivingLines->get($line->id))
<tr><td>{{ $line->product_name }} ({{ $line->unit_code }})</td><td>{{ $receivedLine?->accepted_qty }}</td><td>{{ $receivedLine?->damaged_qty }}</td><td>{{ $receivedLine?->missing_qty }}</td><td>{{ $receivedLine?->reason ?? '—' }}</td></tr>
@endforeach</tbody></table></div>
@else
<p>Enter quantities in the original purchase unit. Accepted means usable; damaged means physically present but not accepted; missing means not received. All three must add up to the billed quantity. Excess deliveries require a separate reviewed invoice; partial receiving is not yet supported.</p>
<form method="post" action="/management/purchases/drafts/{{ $selected->public_id }}/receive">@csrf
<input type="hidden" name="version" value="{{ $selected->version }}">
@if ($selected->group_id === null)<label>Receiving warehouse <select name="warehouse" required><option value="">Select warehouse</option>@foreach ($warehouses as $warehouse)<option value="{{ $warehouse->id }}" @selected(count($warehouses) === 1)>{{ $warehouse->name }}</option>@endforeach</select></label>@else<p>Warehouse is determined by the purchase folder.</p>@endif
<div class="scz-table-scroll"><table class="scz-purchase-grid"><thead><tr><th>Product</th><th>Billed</th><th>Accepted</th><th>Damaged</th><th>Missing</th></tr></thead><tbody>
@foreach ($lines as $line)<tr><td>{{ $line->product_name }} ({{ $line->unit_code }})</td><td>{{ $line->billed_qty }}</td>
@foreach (['accepted', 'damaged', 'missing'] as $kind)<td><input name="lines[{{ $line->id }}][{{ $kind }}]" aria-label="{{ ucfirst($kind) }} quantity for {{ $line->product_name }}" inputmode="decimal" maxlength="20" value="{{ $kind === 'accepted' ? $line->billed_qty : '0' }}" required></td>@endforeach</tr>@endforeach
</tbody></table></div>
<label>Discrepancy explanation (required if any damage or shortage; identify affected products) <textarea name="reason" maxlength="240" rows="3"></textarea></label>
<label><input type="checkbox" name="confirm" value="yes" required> Confirm all physical counts and lock receiving record</label><button>Record physical receiving</button></form>
@endif
</section>
@endif
