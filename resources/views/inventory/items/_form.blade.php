
@php
    $editing = isset($item);
@endphp

@if($errors->any())
    <div style="padding:10px; background:#fde8e8; margin-bottom:12px;">
        <ul style="margin:0; padding-left:20px;">
            @foreach($errors->all() as $error)
                <li>{{ $error }}</li>
            @endforeach
        </ul>
    </div>
@endif

<table class="account-table">

    <tr>
        <th style="width:20%;">Item Category *</th>
        <td style="padding:0;">
            <select name="category_id" class="w-100" required>
                <option value="">Select Category</option>

                @foreach($categories as $category)
                    <option value="{{ $category->id }}"
                        {{ old('category_id', $item->category_id ?? request('category_id')) == $category->id ? 'selected' : '' }}>
                        {{ $category->name }} ({{ $category->code }})
                    </option>
                @endforeach
            </select>
        </td>

        <th style="width:20%;">Item Code *</th>
        <td style="padding:0;">
            <input type="text"
                   name="code"
                   class="w-100"
                   value="{{ old('code', $item->code ?? '') }}"
                   maxlength="50"
                   required
                   placeholder="e.g. FAN-001">
        </td>
    </tr>

    <tr>
        <th>Item Name *</th>
        <td style="padding:0;">
            <input type="text"
                   name="name"
                   class="w-100"
                   value="{{ old('name', $item->name ?? '') }}"
                   maxlength="255"
                   required
                   placeholder="e.g. Ceiling Fan">
        </td>

        <th>Item Type *</th>
        <td style="padding:0;">
            <select name="item_type" class="w-100" required>
                <option value="">Select Type</option>
                <option value="consumable"
                    {{ old('item_type', $item->item_type ?? '') === 'consumable' ? 'selected' : '' }}>
                    Consumable
                </option>
                <option value="non_consumable"
                    {{ old('item_type', $item->item_type ?? '') === 'non_consumable' ? 'selected' : '' }}>
                    Non-consumable
                </option>
            </select>
        </td>
    </tr>

    <tr>
        <th>Tracking Method *</th>
        <td style="padding:0;">
            <select name="tracking_method" class="w-100" required>
                <option value="">Select Tracking Method</option>
                <option value="individual"
                    {{ old('tracking_method', $item->tracking_method ?? '') === 'individual' ? 'selected' : '' }}>
                    Individual — Each physical item
                </option>
                <option value="bulk"
                    {{ old('tracking_method', $item->tracking_method ?? '') === 'bulk' ? 'selected' : '' }}>
                    Bulk — Quantity-based stock
                </option>
            </select>
        </td>

        <th>Unit of Measure *</th>
        <td style="padding:0;">
            <input type="text"
                   name="unit_of_measure"
                   class="w-100"
                   value="{{ old('unit_of_measure', $item->unit_of_measure ?? 'piece') }}"
                   maxlength="50"
                   required
                   placeholder="e.g. piece, box, litre, metre">
        </td>
    </tr>

    <tr>
        <th>Minimum Stock Level</th>
        <td style="padding:0;">
            <input type="number"
                   name="minimum_stock_level"
                   class="w-100"
                   value="{{ old('minimum_stock_level', $item->minimum_stock_level ?? '') }}"
                   min="0"
                   step="0.001"
                   placeholder="Optional">
        </td>

        <th>Manufacturer</th>
        <td style="padding:0;">
            <input type="text"
                   name="manufacturer"
                   class="w-100"
                   value="{{ old('manufacturer', $item->manufacturer ?? '') }}"
                   maxlength="255">
        </td>
    </tr>

    <tr>
        <th>Model Number</th>
        <td colspan="3" style="padding:0;">
            <input type="text"
                   name="model_number"
                   class="w-100"
                   value="{{ old('model_number', $item->model_number ?? '') }}"
                   maxlength="255">
        </td>
    </tr>

    <tr>
        <th>Description</th>
        <td colspan="3" style="padding:0;">
            <textarea name="description"
                      class="w-100"
                      rows="3"
                      maxlength="2000">{{ old('description', $item->description ?? '') }}</textarea>
        </td>
    </tr>

    <tr>
        <th>Reference Image</th>
        <td colspan="3" style="padding:5px 0;">

            <input type="file"
                   name="image"
                   id="image"
                   accept="image/jpeg,image/png,image/webp">

            <div style="margin-top:5px;">
                <small class="text-muted">
                    Optional. JPG, PNG or WebP. Maximum upload size: 5 MB.
                    The image will be resized and converted to WebP automatically.
                </small>
            </div>

            <div id="image-preview-container" style="margin-top:10px;">

                @if($editing && $item->image_path)
                    <div id="current-image-container">
                        <div style="margin-bottom:5px;">Current image:</div>

                        <img src="{{ asset('storage/' . $item->image_path) }}"
                             alt="Current catalogue item image"
                             id="current-image"
                             style="max-width:140px; max-height:140px; object-fit:contain;">

                        <div style="margin-top:5px;">
                            <label>
                                <input type="checkbox"
                                       name="remove_image"
                                       id="remove_image"
                                       value="1"
                                       {{ old('remove_image') ? 'checked' : '' }}>
                                Remove current image
                            </label>
                        </div>
                    </div>
                @endif

                <div id="selected-image-container" style="display:none; margin-top:10px;">
                    <div style="margin-bottom:5px;">Selected image preview:</div>

                    <img id="selected-image-preview"
                         src=""
                         alt="Selected image preview"
                         style="max-width:140px; max-height:140px; object-fit:contain;">
                </div>

            </div>
        </td>
    </tr>

</table>

<div style="display:flex; justify-content:flex-end; align-items:center; flex-wrap:nowrap; gap:6px; margin-top:12px;">

    <a href="{{ route('inventory.items.index') }}" class="btn btn-secondary">
        Cancel
    </a>

    <button type="submit" class="btn btn-primary">
        {{ $editing ? 'Update Item' : 'Save Item' }}
    </button>

</div>

<script>
document.addEventListener('DOMContentLoaded', function () {

    const imageInput = document.getElementById('image');
    const removeCheckbox = document.getElementById('remove_image');
    const currentImageContainer = document.getElementById('current-image-container');
    const selectedImageContainer = document.getElementById('selected-image-container');
    const selectedImagePreview = document.getElementById('selected-image-preview');

    if (imageInput) {
        imageInput.addEventListener('change', function () {

            const file = this.files[0];

            if (!file) {
                selectedImageContainer.style.display = 'none';
                selectedImagePreview.src = '';
                return;
            }

            selectedImagePreview.src = URL.createObjectURL(file);
            selectedImageContainer.style.display = 'block';

            if (removeCheckbox) {
                removeCheckbox.checked = false;
            }

            if (currentImageContainer) {
                currentImageContainer.style.display = 'block';
            }
        });
    }

    if (removeCheckbox) {
        removeCheckbox.addEventListener('change', function () {

            if (this.checked && currentImageContainer) {
                currentImageContainer.style.display = 'none';
            } else if (currentImageContainer) {
                currentImageContainer.style.display = 'block';
            }

        });
    }

});
</script>
