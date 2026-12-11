<label class="block">Product name <input name="name" maxlength="160" value="{{ $item->name ?? '' }}" required></label>
<label class="block">Model <input name="model" maxlength="120" value="{{ $item->model ?? '' }}"></label>
<label class="block">Barcode (optional) <input name="barcode" maxlength="64" value="{{ $item->barcode ?? '' }}"></label>
<label class="block">Category <select name="category" required><option value="">Select category</option>@foreach ($categories as $category)<option value="{{ $category->id }}" @selected(isset($item) && (int) $item->category_id === (int) $category->id)>{{ $category->name }} ({{ $category->kind }})</option>@endforeach</select></label>
<label class="block">Brand <select name="brand"><option value="">Unbranded</option>@foreach ($brands as $brand)<option value="{{ $brand->id }}" @selected(isset($item) && (int) $item->brand_id === (int) $brand->id)>{{ $brand->name }}</option>@endforeach</select></label>
<details class="scz-cat-attributes"><summary>Technical attributes</summary>
<p>Enter values only for the selected category type. Leave unknown values blank; they are not inferred.</p>
@php($stored = isset($item) ? json_decode($item->attributes, true) : [])
@foreach ($attributeTypes as $kind => $fields)
@if (count($fields) > 0)
<fieldset class="scz-cat-attribute-group"><legend>{{ ucfirst($kind) }}</legend>
@foreach ($fields as $field)
<label>{{ str_replace('_', ' ', strtoupper($field)) }} <input name="attributes[{{ $field }}]" inputmode="decimal" maxlength="20" value="{{ $stored[$field] ?? '' }}"></label>
@endforeach
</fieldset>
@endif
@endforeach
</details>
<label class="block">Reviewed duplicate reason (only if similar product is legitimate) <input name="reason" maxlength="240"></label>
<label class="block">Fresh authenticator code <input name="code" inputmode="numeric" pattern="[0-9]{6}" maxlength="6" autocomplete="off" required></label>
