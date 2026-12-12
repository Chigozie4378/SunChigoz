<details class="scz-media-rename">
<summary>Rename media</summary>
<form method="post" action="/management/gallery/rename/{{ $asset->public_id }}">@csrf
<input type="hidden" name="product" value="{{ $product }}">
<input type="hidden" name="expected_name" value="{{ $asset->name }}">
<label>New media name <input name="name" value="{{ $asset->name }}" maxlength="160" required></label>
<button>Save name</button>
</form>
</details>
