<label>Supplier name <input name="name" value="{{ $supplier?->name ?? '' }}" required maxlength="160"></label>
<label>Phone <input name="phone" value="{{ $supplier?->phone ?? '' }}" maxlength="40"></label>
<label>Email <input type="email" name="email" value="{{ $supplier?->email ?? '' }}" maxlength="254"></label>
<label>Address <input name="address" value="{{ $supplier?->address ?? '' }}" maxlength="240"></label>
