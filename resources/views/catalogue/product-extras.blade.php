<fieldset data-scz-step="web" class="scz-product-panel"><legend>Draft storefront content (optional)</legend>
    <p>Content is saved privately. Product publication is not enabled.</p>
    <label>Description <textarea name="description" maxlength="4000" rows="4">{{ $item->description ?? '' }}</textarea></label>
    <label>Web slug <input name="slug" maxlength="160" value="{{ $item->slug ?? '' }}" placeholder="550w-solar-panel"></label>
    <label>SEO title <input name="seo_title" maxlength="120" value="{{ $item->seo_title ?? '' }}"></label>
    <label>SEO description <input name="seo_description" maxlength="320" value="{{ $item->seo_description ?? '' }}"></label>
</fieldset>
<fieldset data-scz-step="technical" class="scz-product-panel"><legend>Technical attributes</legend>
<p>Enter values only for the selected category type. Leave unknown values blank; they are not inferred.</p>
@php($stored = isset($item) ? json_decode($item->attributes, true) : [])
@foreach ($attributeTypes as $kind => $fields)
@if (count($fields) > 0)
<fieldset class="scz-cat-attribute-group" data-scz-attribute-kind="{{ $kind }}"><legend>{{ ucfirst($kind) }}</legend>
@foreach ($fields as $field)
<label>{{ str_replace('_', ' ', strtoupper($field)) }} <input name="attributes[{{ $field }}]" inputmode="decimal" maxlength="20" value="{{ $stored[$field] ?? '' }}"></label>
@endforeach
</fieldset>
@endif
@endforeach
</fieldset>

<fieldset data-scz-step="media" class="scz-product-panel"><legend>Images and video</legend>
@if (isset($item))<p>Save any unsaved product edits before opening the shared media gallery.</p><a href="/management/gallery?product={{ $item->public_id }}">Open media picker</a>
@else<p>Save the product first to create its permanent identity. Then choose media from the product list or edit page. You may also <a href="/management/gallery">prepare media in the gallery</a> before creating products.</p>@endif
</fieldset>
