@extends('identity.layout')
@section('title', 'Purchase account & pricing')
@section('content')
<h1>Purchase account &amp; pricing</h1>
<p>Recorded landed costs, price proposals and approved central selling-price versions. Moving average stock cost and POS/ecommerce consumption remain unavailable. Only the Director can publish a central price version.</p>
@if (session()->has('purchase_message'))<p class="scz-cat-message" role="status">{{ session('purchase_message') }}</p>@endif
<nav class="scz-cat-actions">@if ($canApprove)<a href="/management/purchases#purchase-groups">Purchase folders</a>@endif<a href="#cost-reviews">Cost review queue</a><a href="#recorded-costs">Recorded costs &amp; proposed prices</a></nav>
<div class="scz-pricing-summary"><article>Quote increases<strong>{{ $increases }}</strong></article><article>Quote decreases<strong>{{ $decreases }}</strong></article><article>Pending reviews<strong>{{ $reviewCount }}</strong></article></div>
<section class="scz-cost-preview" id="cost-reviews"><h2>Purchase price changes · {{ $reviewCount }} pending</h2>
<p>Potential changes compare the supplier's original quote per base unit with the last recorded quote for the same product and supplier in this branch, from another folder. Confirm tax and commercial comparability before acting. Acknowledgement never changes prices. Showing up to 50 pending reviews.</p>
@forelse ($reviews as $review)
@php($details = json_decode($review->inputs, true, 512, JSON_THROW_ON_ERROR))
<article class="rounded border p-4"><h3>{{ $details['product'] }} · {{ $details['supplier'] }}</h3>
<p><strong>{{ ucfirst($review->direction) }}</strong> · Previous quote ₦{{ $review->previous_quote }} → New quote ₦{{ $review->quote_base }} per base unit</p>
<p>Previous landed unit cost ₦{{ $review->previous_cost }} · New landed unit cost ₦{{ $review->base_cost }}</p>
@if ($canApprove)<a href="/management/purchases?group_filter={{ $review->folder }}#purchase-cost-preview">View folder</a>@endif
@if ($canApprove)<form method="post" action="/management/purchases/pricing/reviews/{{ $review->public_id }}">@csrf<label>Review outcome / no-change reason <input name="reason" required maxlength="240"></label><button>Acknowledge review</button></form>@endif
</article>
@empty<p>No pending comparable quote changes.</p>@endforelse
</section>
<section class="scz-cost-preview" id="recorded-costs"><h2>Recorded cost lines and three-tier proposals</h2>
<p>Historical folder versions remain visible. Proposals use the highest landed cost of that product in the selected current folder version as a provisional floor, not a final stock valuation. Amounts are per base unit.</p>
@forelse ($costLines as $line)
@php($details = json_decode($line->inputs, true, 512, JSON_THROW_ON_ERROR))
@php($price = $prices->get($line->product_id))
@php($effective = $published->get($line->product_id))
<article class="rounded border p-4"><h3>{{ $details['product'] }} <small>{{ $details['sku'] }}</small></h3>
<p>{{ $details['supplier'] }} · @if ($canApprove)<a href="/management/purchases?group_filter={{ $line->folder }}#purchase-cost-preview">{{ $line->vehicle }}</a>@else{{ $line->vehicle }}@endif · Folder version {{ $line->group_version }}</p>
<div class="scz-table-scroll"><table><thead><tr><th>Purchased / {{ $details['purchase_unit'] }}</th><th>Quote / base unit</th><th>Landed cost / base unit</th><th>Bulk proposal</th><th>Wholesale proposal</th><th>Retail proposal</th></tr></thead><tbody><tr><td>₦{{ $details['purchase_price'] }}</td><td>₦{{ $line->quote_base }}</td><td>₦{{ $line->base_cost }}</td><td>{{ $price === null ? 'Not set' : '₦'.$price->bulk }}</td><td>{{ $price === null ? 'Not set' : '₦'.$price->wholesale }}</td><td>{{ $price === null ? 'Not set' : '₦'.$price->retail }}</td></tr></tbody></table></div>
@if ($effective !== null)
<p><strong>Effective central prices · version {{ $effective->version }}</strong> · Published {{ date('Y-m-d H:i', (int) $effective->effective_at) }} (server time)</p>
<p>Bulk ₦{{ $effective->bulk }} · Wholesale ₦{{ $effective->wholesale }} · Retail ₦{{ $effective->retail }}</p>
@else<p>No central selling price published.</p>@endif
@if ($price !== null)<p>Latest proposal version {{ $price->version }} @if ($canApprove) · {{ $price->reason }} @endif</p>@endif
@if ($canApprove && $price !== null && (string) $price->cost_line_id === (string) $line->id && ($effective === null || (string) $effective->proposal_id !== (string) $price->id) && $line->folder_status === 'finalized' && (string) $line->current_version === (string) $line->group_version)
<form method="post" action="/management/purchases/pricing/publications/{{ $line->public_id }}">@csrf
<input type="hidden" name="version" value="{{ $price->version }}">
<label>Approval reason <input name="reason" required maxlength="240"></label>
<label>Fresh Director authenticator code <input name="code" type="password" inputmode="numeric" pattern="[0-9]{6}" required autocomplete="off"></label>
<label><input type="checkbox" name="confirm" value="yes" required> Approve these three central prices now; no automatic stock or sales posting</label><button>Publish central price version</button></form>
@endif
@if ($canWrite && $line->folder_status === 'finalized' && (string) $line->current_version === (string) $line->group_version)
<form method="post" action="/management/purchases/pricing/proposals/{{ $line->public_id }}">@csrf
<input type="hidden" name="version" value="{{ $price->version ?? 0 }}">
<label>Bulk price (₦) <input name="bulk" inputmode="decimal" required maxlength="20" value="{{ $price->bulk ?? '' }}"></label>
<label>Wholesale price (₦) <input name="wholesale" inputmode="decimal" required maxlength="20" value="{{ $price->wholesale ?? '' }}"></label>
<label>Retail price (₦) <input name="retail" inputmode="decimal" required maxlength="20" value="{{ $price->retail ?? '' }}"></label>
<label>Reason <input name="reason" required maxlength="240"></label>
<label><input type="checkbox" name="confirm" value="yes" required> Save internal proposal only (no automatic repricing)</label><button>Save new price proposal version</button></form>
@else<p>Historical or read-only cost record; price proposal changes unavailable here.</p>@endif
</article>
@empty<p>No saved cost versions. Finalize a clean purchase folder and save its cost version first.</p>@endforelse
{{ $costLines->links() }}
</section>
@endsection
