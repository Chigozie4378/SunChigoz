<label class="block">Product name <input name="name" maxlength="160" value="{{ $item->name ?? '' }}" required></label>
<label class="block">Model <input name="model" maxlength="120" value="{{ $item->model ?? '' }}"></label>
<label class="block">Barcode (optional) <input name="barcode" maxlength="64" value="{{ $item->barcode ?? '' }}"></label>
<label class="block">Category <select name="category" required><option value="">Select category</option>@foreach ($categories as $category)<option value="{{ $category->id }}" @selected(isset($item) && (int) $item->category_id === (int) $category->id)>{{ $category->name }} ({{ $category->kind }})</option>@endforeach</select><small><a href="#master-category">Manage categories</a></small></label>
<label class="block">Brand <select name="brand"><option value="">Unbranded</option>@foreach ($brands as $brand)<option value="{{ $brand->id }}" @selected(isset($item) && (int) $item->brand_id === (int) $brand->id)>{{ $brand->name }}</option>@endforeach</select><small><a href="#master-brand">Manage brands</a></small></label>
<label class="block">Product family (optional) <select name="family"><option value="">No family</option>@foreach ($families as $family)<option value="{{ $family->id }}" @selected(isset($item) && (int) $item->family_id === (int) $family->id)>{{ $family->name }}</option>@endforeach</select><small><a href="#master-family">Manage families</a> — each variant keeps its own SKU and inventory identity.</small></label>
<details class="scz-cat-attributes scz-cat-wide"><summary>Draft storefront content (optional)</summary>
    <p>Content is saved privately. Product publication is not enabled.</p>
    <label>Description <textarea name="description" maxlength="4000" rows="4">{{ $item->description ?? '' }}</textarea></label>
    <label>Web slug <input name="slug" maxlength="160" value="{{ $item->slug ?? '' }}" placeholder="550w-solar-panel"></label>
    <label>SEO title <input name="seo_title" maxlength="120" value="{{ $item->seo_title ?? '' }}"></label>
    <label>SEO description <input name="seo_description" maxlength="320" value="{{ $item->seo_description ?? '' }}"></label>
</details>
<details class="scz-cat-attributes scz-cat-wide"><summary>Technical attributes</summary>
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
