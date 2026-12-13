<dialog data-scz-product-dialog class="scz-inline-product-dialog rounded border p-4" aria-labelledby="inline-product-title">
<h2 id="inline-product-title">Create stock product</h2>
<p>Creates a reusable Catalogue product immediately, without changing stock or saving this purchase. Use the Catalogue for advanced technical and ecommerce content.</p>
<form method="post" action="/management/purchases/products" data-scz-inline-product>@csrf
<label>Product name <input name="name" maxlength="160" required></label>
<label>Model <input name="model" maxlength="120"></label>
<label>SKU (leave blank to generate automatically) <input name="sku" maxlength="64"></label>
<label>Barcode <input name="barcode" maxlength="64"></label>
<label>Category <select name="category" required><option value="">Select category</option>@foreach ($productCreation['categories'] as $category)<option value="{{ $category->id }}">{{ $category->name }}</option>@endforeach</select></label>
<label>Brand <select name="brand"><option value="">Unbranded</option>@foreach ($productCreation['brands'] as $brand)<option value="{{ $brand->id }}">{{ $brand->name }}</option>@endforeach</select></label>
<label>Base unit <select name="base_unit" required><option value="">Select unit</option>@foreach ($productCreation['units'] as $unit)<option value="{{ $unit->id }}">{{ $unit->name }} ({{ $unit->code }})</option>@endforeach</select></label>
@foreach (['purchase' => 'Purchase', 'sale' => 'Sale'] as $kind => $caption)
<label>{{ $caption }} unit <select name="{{ $kind }}_unit"><option value="">Same as base unit</option>@foreach ($productCreation['units'] as $unit)<option value="{{ $unit->id }}">{{ $unit->name }}</option>@endforeach</select></label>
<label>{{ $caption }} conversion to base unit <input name="{{ $kind }}_factor" inputmode="decimal" maxlength="20" value="1" required></label>
@endforeach
<label><input type="checkbox" name="divisible" value="yes"> Allow fractional base quantities</label>
<label><input type="checkbox" name="serial_required" value="yes"> Serial tracking</label>
<label><input type="checkbox" name="batch_tracking" value="yes"> Batch tracking</label>
<label>Warranty months <input type="number" name="warranty_months" min="0" max="600" value="0" required></label>
<label>Reviewed duplicate reason (if legitimate) <input name="reason" maxlength="240"></label>
<p role="status" data-scz-inline-status></p>
<button type="submit">Create and select product</button> <button type="button" data-scz-close-product>Close</button>
</form>
</dialog>
