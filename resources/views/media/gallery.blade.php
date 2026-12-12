@extends('identity.layout')
@section('title', 'Media gallery')
@section('content')
<h1>Media gallery</h1>
<p>Reusable images and short videos for your catalogue. Attach the same asset to multiple products without uploading it again. All media remains private.</p>
@if (session()->has('media_message'))<p class="scz-cat-message" role="status">{{ session('media_message') }}</p>@endif
@if ($selected)
<section class="rounded border p-4 scz-media-selected"><h2>Picking media for {{ $selected->name }} ({{ $selected->sku }})</h2>
<a href="/management/catalogue?section=edit&amp;edit={{ $selected->public_id }}">Return to product</a>
<p>{{ count($attached) }} attached · First image becomes primary automatically. Choose another primary below.</p>
<div class="scz-media-grid">
@foreach ($attached as $asset)
<article class="scz-media-card">
@include('media.preview', ['asset' => $asset])
@include('media.rename-form', ['asset' => $asset])
<strong>{{ $asset->name }}</strong><small>{{ $asset->is_primary ? 'Primary image' : ucfirst($asset->kind) }}</small>
@if ($asset->kind === 'image' && ! $asset->is_primary)
@include('media.link-form', ['asset' => $asset, 'action' => 'primary', 'label' => 'Make primary'])
@endif
@include('media.link-form', ['asset' => $asset, 'action' => 'detach', 'label' => 'Remove from this product'])
</article>
@endforeach
</div></section>
@elseif ($product !== '')<p class="scz-cat-message">The requested product is unavailable.</p>@endif
<div class="scz-cat-kpis">
@foreach (['All images'=>$images,'Used images'=>$usedImages,'Unused images'=>$images-$usedImages,'Videos'=>$videos] as $label=>$count)
<article><small>{{ $label }}</small><strong>{{ $count }}</strong></article>
@endforeach
</div>
<p>{{ $total }} total media assets · {{ $usedCount }} used · {{ $total - $usedCount }} unused (across images and videos)</p>
<nav class="scz-cat-actions" aria-label="Gallery views">
@foreach ([''=>'All media','used'=>'Used','unused'=>'Unused'] as $filter=>$label)
<a href="/management/gallery?usage={{ $filter }}&amp;product={{ $product }}" @if ($usage === $filter) aria-current="page" @endif>{{ $label }}</a>
@endforeach
<a href="/management/catalogue">Product catalogue</a>
</nav>
<section class="rounded border p-4 scz-media-selected"><h2>Upload media</h2>
<p>Images are decoded and optimized into WebP previews (up to 1600 px) and 360 px thumbnails. Compression is high quality, not mathematically lossless. Retain original files separately. Current PHP upload limit: {{ ini_get('upload_max_filesize') }}; application limit 12 MiB.</p>
<p>{{ $videoAvailable ? 'Short MP4/MOV clips up to 60 seconds are accepted and optimized to 720p H.264/AAC.' : 'Video upload is disabled until reviewed FFmpeg and FFprobe tools are installed on the dedicated runtime.' }}</p>
<form method="post" action="/management/gallery/upload" enctype="multipart/form-data" data-scz-single-upload>@csrf
<input type="hidden" name="product" value="{{ $product }}">
<label>Media name <input name="name" maxlength="160" required></label>
<label>File <input type="file" name="asset" accept="image/jpeg,image/png,image/webp{{ $videoAvailable ? ',video/mp4,video/quicktime' : '' }}" required></label>
<img data-scz-single-preview class="scz-bulk-preview" alt="Selected image preview" hidden>
<button>Optimize and add to gallery</button>
</form>
<section data-scz-bulk-upload class="scz-bulk-upload" hidden aria-label="Multiple image upload">
<h3>Upload multiple images</h3>
<p>Choose or drop up to 30 JPEG, PNG or WebP images at a time. Each is sent separately and optimized using the existing server limits. Edit names or remove files before uploading. Use the single-file form above for video.</p>
<div data-scz-drop-zone class="scz-bulk-drop">
<label>Choose images or drag and drop here <input data-scz-bulk-files type="file" multiple accept="image/jpeg,image/png,image/webp"></label>
</div>
<ul data-scz-bulk-list class="scz-bulk-list" aria-label="Selected images"></ul>
<p data-scz-bulk-summary role="status" aria-live="polite"></p>
<div class="scz-cat-actions">
<button type="button" data-scz-bulk-start disabled>Upload selected images</button>
<button type="button" data-scz-bulk-clear disabled>Clear selection</button>
<button type="button" data-scz-bulk-refresh hidden>Refresh gallery</button>
</div>
</section></section>
<section class="rounded border p-4 scz-media-selected"><h2>Browse gallery</h2>
<nav class="scz-cat-actions" aria-label="Gallery categories">
@foreach ($categories as $c)
@if ($c->uses > 0)<a href="/management/gallery?usage=used&amp;category={{ $c->id }}&amp;product={{ $product }}" @if ((string) $c->id === $category) aria-current="page" @endif>{{ $c->name }} ({{ $c->uses }})</a>@endif
@endforeach
</nav>
<form class="scz-cat-search" method="get" action="/management/gallery" data-scz-live-search="gallery-results">
<input type="hidden" name="product" value="{{ $product }}">
<label>Search media <input type="search" name="q" value="{{ $search }}" maxlength="100" autocomplete="off"></label>
<label>Usage <select name="usage"><option value="">All</option><option value="used" @selected($usage === 'used')>Used</option><option value="unused" @selected($usage === 'unused')>Unused</option></select></label>
<label>Media type <select name="kind"><option value="">All ({{ $total }})</option><option value="image" @selected($kind === 'image')>Images ({{ $images }})</option><option value="video" @selected($kind === 'video')>Videos ({{ $videos }})</option></select></label>
<label>Used in product category <select name="category"><option value="">All categories</option>@foreach ($categories as $c)<option value="{{ $c->id }}" @selected((string) $c->id === $category)>{{ $c->name }} ({{ $c->uses }})</option>@endforeach</select></label>
<span data-scz-search-status role="status"></span>
</form>
<div id="gallery-results" aria-live="polite"><div class="scz-media-grid">
@forelse ($assets as $asset)
<article class="scz-media-card">
@include('media.preview', ['asset' => $asset])
@include('media.rename-form', ['asset' => $asset])
<strong>{{ $asset->name }}</strong><small>{{ ucfirst($asset->kind) }} · {{ number_format($asset->bytes / 1024, 1) }} KB · {{ $asset->uses ? 'Used by '.$asset->uses.' product(s)' : 'Unused' }}</small>
<small>Uploaded {{ number_format($asset->original_bytes / 1024, 1) }} KB</small>
@if ($selected)
@if ($links->has($asset->id))<small>Already attached{{ $links->get($asset->id)->is_primary ? ' · Primary' : '' }}</small>
@else @include('media.link-form', ['asset' => $asset, 'action' => 'attach', 'label' => 'Use for this product']) @endif
@endif
</article>
@empty<p>No media match this view.</p>@endforelse
</div><div class="scz-cat-page"><span>{{ $assets->total() }} matching assets · Page {{ $assets->currentPage() }} of {{ $assets->lastPage() }}</span>
@if ($assets->previousPageUrl())<a href="{{ $assets->previousPageUrl() }}">Previous</a>@endif
@if ($assets->nextPageUrl())<a href="{{ $assets->nextPageUrl() }}">Next</a>@endif
</div></div></section>
@endsection
