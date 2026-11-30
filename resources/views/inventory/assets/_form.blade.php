
@php
    $selectedCatalogueItemId = old('inventory_item_id', $asset->inventory_item_id ?? '');
    $selectedCatalogueItem = $items->firstWhere('id', $selectedCatalogueItemId);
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
<div style="font-size:12px; color:#b00020;">
    Catalogue items loaded: {{ $items->count() }}
</div>
    <tr>
        <th style="width:20%;">Catalogue Item *</th>
        <td style="padding:0; position:relative;">

            <input type="hidden"
                   name="inventory_item_id"
                   id="inventory_item_id"
                   value="{{ $selectedCatalogueItemId }}">

            <input type="text"
                   id="catalogue_item_search"
                   class="w-100"
                   value="{{ $selectedCatalogueItem ? $selectedCatalogueItem->name . ' (' . $selectedCatalogueItem->code . ')' : '' }}"
                   placeholder="Search catalogue item by name or code..."
                   autocomplete="off"
                   required>

            <div id="catalogue_item_results"
                 style="display:none; position:absolute; top:100%; left:0; right:0; z-index:1000; background:#fff; border:1px solid #aeb8c2; max-height:220px; overflow-y:auto;">
            </div>

        </td>

        <th style="width:20%;">Manufacturer Serial Number</th>
        <td style="padding:0;">
            <input type="text"
                   name="serial_number"
                   class="w-100"
                   value="{{ old('serial_number', $asset->serial_number ?? '') }}"
                   maxlength="150">
        </td>
    </tr>

    <!-- IF (!asset(dollar _> asset)) -->
<tr>
    <th>Location</th>
    <td style="padding:0;">
        <select name="location_id" class="w-100" required>
            <option value="">Select Location</option>
            @foreach($locations as $location)
                <option value="{{ $location->id }}"
                    {{ old('location_id', $asset->location_id ?? '') == $location->id ? 'selected' : '' }}>
                    {{ $location->name }}
                </option>
            @endforeach
        </select>
    </td>
    <th>Department</th>
    <td style="padding:0;">
        <select name="department_id" class="w-100">
            <option value="">Select Department</option>
            @foreach($departments as $department)
                <option value="{{ $department->id }}"
                    {{ old('department_id', $asset->department_id ?? '') == $department->id ? 'selected' : '' }}>
                    {{ $department->name }}
                </option>
            @endforeach
        </select>
    </td>
</tr>
    <!-- end if -->

    <tr>
        <th>Condition *</th>
        <td style="padding:0;">
            <select name="condition" class="w-100" required>
                @foreach([
                    'good' => 'Good',
                    'fair' => 'Fair',
                    'damaged' => 'Damaged',
                    'non_functional' => 'Non-functional',
                ] as $value => $label)
                    <option value="{{ $value }}"
                        {{ old('condition', $asset->condition ?? 'good') === $value ? 'selected' : '' }}>
                        {{ $label }}
                    </option>
                @endforeach
            </select>
        </td>

        <th>Status *</th>
        <td style="padding:0;">
            <select name="status" class="w-100" required>
                @foreach([
                    'active' => 'Active',
                    'in_repair' => 'In Repair',
                    'retired' => 'Retired',
                    'lost' => 'Lost',
                ] as $value => $label)
                    <option value="{{ $value }}"
                        {{ old('status', $asset->status ?? 'active') === $value ? 'selected' : '' }}>
                        {{ $label }}
                    </option>
                @endforeach
            </select>
        </td>
    </tr>

    <tr>
        <th>Purchase Date</th>
        <td style="padding:0;">
            <input type="date"
                   name="purchase_date"
                   class="w-100"
                   value="{{ old('purchase_date', isset($asset) && $asset->purchase_date ? $asset->purchase_date->format('Y-m-d') : '') }}">
        </td>

        <th>Warranty Expiry</th>
        <td style="padding:0;">
            <input type="date"
                   name="warranty_expiry"
                   class="w-100"
                   value="{{ old('warranty_expiry', isset($asset) && $asset->warranty_expiry ? $asset->warranty_expiry->format('Y-m-d') : '') }}">
        </td>
    </tr>

    <tr>
        <th>Notes</th>
        <td colspan="3" style="padding:0;">
            <textarea name="notes"
                      class="w-100"
                      rows="3"
                      maxlength="5000">{{ old('notes', $asset->notes ?? '') }}</textarea>
        </td>
    </tr>

</table>

<div style="display:flex; justify-content:flex-end; align-items:center; flex-wrap:nowrap; gap:6px; margin-top:12px;">

    <a href="{{ route('inventory.assets.index') }}" class="btn btn-secondary">
        Cancel
    </a>

    <button type="submit" class="btn btn-primary">
        {{ isset($asset) ? 'Update Asset' : 'Register Asset' }}
    </button>

</div>

<script>
document.addEventListener('DOMContentLoaded', function () {

const items = {{ Illuminate\Support\Js::from(
    $items->map(fn ($item) => [
        'id' => $item->id,
        'name' => $item->name,
        'code' => $item->code,
    ])->values()
) }};;

    const searchInput = document.getElementById('catalogue_item_search');
    const hiddenInput = document.getElementById('inventory_item_id');
    const resultsContainer = document.getElementById('catalogue_item_results');

    function selectItem(item) {
        hiddenInput.value = item.id;
        searchInput.value = item.name + ' (' + item.code + ')';
        searchInput.setCustomValidity('');
        resultsContainer.style.display = 'none';
        resultsContainer.innerHTML = '';
    }

    function showResults(query) {

        resultsContainer.innerHTML = '';

        const filteredItems = items.filter(function (item) {
            return (
                item.name.toLowerCase().includes(query) ||
                item.code.toLowerCase().includes(query)
            );
        }).slice(0, 30);

        if (filteredItems.length === 0) {
            const emptyMessage = document.createElement('div');
            emptyMessage.style.padding = '9px';
            emptyMessage.textContent = 'No matching catalogue items found.';
            resultsContainer.appendChild(emptyMessage);
            resultsContainer.style.display = 'block';
            return;
        }

        filteredItems.forEach(function (item) {

            const option = document.createElement('div');

            option.style.padding = '8px 10px';
            option.style.cursor = 'pointer';
            option.style.borderBottom = '1px solid #e4e9ed';
            option.textContent = item.name + ' (' + item.code + ')';

            option.addEventListener('mouseenter', function () {
                option.style.background = '#eef3f7';
            });

            option.addEventListener('mouseleave', function () {
                option.style.background = '#fff';
            });

            option.addEventListener('mousedown', function (event) {
                event.preventDefault();
                selectItem(item);
            });

            resultsContainer.appendChild(option);
        });

        resultsContainer.style.display = 'block';
    }

    searchInput.addEventListener('input', function () {

        hiddenInput.value = '';
        searchInput.setCustomValidity('Select a catalogue item from the suggestions.');

        const query = this.value.trim().toLowerCase();

        if (!query) {
            resultsContainer.style.display = 'none';
            resultsContainer.innerHTML = '';
            return;
        }

        showResults(query);
    });

    searchInput.addEventListener('focus', function () {
        showResults(this.value.trim().toLowerCase());
    });

    document.addEventListener('click', function (event) {
        if (!searchInput.contains(event.target) &&
            !resultsContainer.contains(event.target)) {
            resultsContainer.style.display = 'none';
        }
    });

    if (hiddenInput.value) {
        const selectedItem = items.find(function (item) {
            return String(item.id) === String(hiddenInput.value);
        });

        if (selectedItem) {
            selectItem(selectedItem);
        } else {
            searchInput.setCustomValidity('Select a catalogue item from the suggestions.');
        }
    } else {
        searchInput.setCustomValidity('Select a catalogue item from the suggestions.');
    }

});
</script>
