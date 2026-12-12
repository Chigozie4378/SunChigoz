@if ($asset->kind === 'image')
<a href="/management/gallery/file/{{ $asset->public_id }}/full" target="_blank" rel="noopener"><img class="scz-media-preview" loading="lazy" decoding="async" width="360" height="220" src="/management/gallery/file/{{ $asset->public_id }}/thumb" alt="{{ $asset->name }}"></a>
@else
<video class="scz-media-preview" controls preload="none" src="/management/gallery/file/{{ $asset->public_id }}/full" aria-label="{{ $asset->name }}"></video>
@endif
