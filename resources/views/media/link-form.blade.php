<form method="post" action="/management/gallery/link/{{ $asset->public_id }}/{{ $action }}">@csrf
<input type="hidden" name="product" value="{{ $selected->public_id }}"><button>{{ $label }}</button>
</form>
