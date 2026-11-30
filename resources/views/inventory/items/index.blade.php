
@extends('layouts.app')

@section('title', 'Item Catalogue')
@section('topbar-title', 'Inventory / Item Catalogue')

@section('content')

<div class="page-content">

    @if(session('success'))
        <div class="alert alert-success">
            {{ session('success') }}
        </div>
    @endif

    @if(session('error'))
        <div class="alert alert-danger">
            {{ session('error') }}
        </div>
    @endif

    <section class="content-section">
        <div class="panel-heading"
             style="display:flex; justify-content:space-between; align-items:center; flex-wrap:nowrap; gap:10px;">
            <span style="white-space:nowrap;">Item Catalogue</span>

            @if(auth()->user()->hasPermission('inventory.create'))
                <div style="display:inline-flex; align-items:center; flex:0 0 auto; white-space:nowrap;">
                    <a href="{{ route('inventory.items.create') }}"
                       class="btn btn-primary"
                       style="display:inline-flex; align-items:center; justify-content:center; width:auto; white-space:nowrap; flex-shrink:0;">
                        Add Item
                    </a>
                </div>
            @endif
        </div>

        <div class="panel-body">

            <form method="GET" action="{{ route('inventory.items.index') }}">

                <table class="account-table">
                    <tr>
                        <th style="width:20%;">Search</th>
                        <td style="padding:0;">
                            <input type="text"
                                   name="search"
                                   class="w-100"
                                   value="{{ request('search') }}"
                                   placeholder="Search name, code, manufacturer...">
                        </td>
                        <th style="width:20%;">Category</th>
                        <td style="padding:0;">
                            <select name="category_id" class="w-100">
                                <option value="">All Categories</option>
                                @foreach($categories as $category)
                                    <option value="{{ $category->id }}"
                                        {{ request('category_id') == $category->id ? 'selected' : '' }}>
                                        {{ $category->name }}
                                    </option>
                                @endforeach
                            </select>
                        </td>
                    </tr>

                    <tr>
                        <th>Item Type</th>
                        <td style="padding:0;">
                            <select name="item_type" class="w-100">
                                <option value="">All Item Types</option>
                                <option value="consumable" {{ request('item_type') === 'consumable' ? 'selected' : '' }}>
                                    Consumable
                                </option>
                                <option value="non_consumable" {{ request('item_type') === 'non_consumable' ? 'selected' : '' }}>
                                    Non-consumable
                                </option>
                            </select>
                        </td>

                        <th>Tracking Method</th>
                        <td style="padding:0;">
                            <select name="tracking_method" class="w-100">
                                <option value="">All Tracking Methods</option>
                                <option value="individual" {{ request('tracking_method') === 'individual' ? 'selected' : '' }}>
                                    Individual
                                </option>
                                <option value="bulk" {{ request('tracking_method') === 'bulk' ? 'selected' : '' }}>
                                    Bulk
                                </option>
                            </select>
                        </td>
                    </tr>

                    <tr>
                        <th>Status</th>
                        <td style="padding:0;">
                            <select name="status" class="w-100">
                                <option value="">All Statuses</option>
                                <option value="active" {{ request('status') === 'active' ? 'selected' : '' }}>
                                    Active
                                </option>
                                <option value="inactive" {{ request('status') === 'inactive' ? 'selected' : '' }}>
                                    Inactive
                                </option>
                            </select>
                        </td>
                        <td colspan="2" style="padding:0; text-align:right;">
                            <button type="submit" class="btn btn-primary">Filter</button>
                            <a href="{{ route('inventory.items.index') }}" class="btn btn-secondary">Clear</a>
                        </td>
                    </tr>
                </table>

            </form>

        </div>
    </section>

    <section class="content-section">
        <div class="panel-heading">Catalogue Items</div>

        <div class="panel-body">

            <table class="table-compact" style="font-size:12px;">

                <thead>
                    <tr>
                        <th>Image</th>
                        <th>Code</th>
                        <th>Item Name</th>
                        <th>Category</th>
                        <th>Item Type</th>
                        <th>Tracking</th>
                        <th>Unit</th>
                        <th>Status</th>
                        <th>Actions</th>
                    </tr>
                </thead>

                <tbody>
                    @forelse($items as $item)
                        <tr>
                            <td>
                                @if($item->image_path)
                                    <img src="{{ asset('storage/' . $item->image_path) }}"
                                         alt="{{ $item->name }}"
                                         style="width:40px; height:40px; object-fit:contain;">
                                @else
                                    <span class="text-muted">No image</span>
                                @endif
                            </td>

                            <td title="{{ $item->code }}">
                                {{ $item->code }}
                            </td>

                            <td title="{{ $item->name }}">
                                {{ \Illuminate\Support\Str::limit($item->name, 35) }}
                            </td>

                            <td title="{{ $item->category?->name }}">
                                {{ \Illuminate\Support\Str::limit($item->category?->name ?? 'N/A', 25) }}
                            </td>

                            <td>
                                {{ $item->item_type === 'consumable' ? 'Consumable' : 'Non-consumable' }}
                            </td>

                            <td>
                                {{ ucfirst($item->tracking_method) }}
                            </td>

                            <td>{{ $item->unit_of_measure }}</td>

                            <td>
                                <span class="status {{ $item->is_active ? 'status-active' : 'status-inactive' }}">
                                    {{ $item->is_active ? 'Active' : 'Inactive' }}
                                </span>
                            </td>

                            <td style="padding:0; white-space:nowrap;">
                                @if(auth()->user()->hasPermission('inventory.update'))
                                    <a href="{{ route('inventory.items.edit', $item) }}"
                                       class="btn btn-secondary">
                                        Edit
                                    </a>

                                    <form method="POST"
                                          action="{{ route('inventory.items.toggle-status', $item) }}"
                                          style="margin:0; padding:0; display:inline-flex;"
                                          onsubmit="return confirm('Are you sure you want to {{ $item->is_active ? 'deactivate' : 'activate' }} this item?');">
                                        @csrf
                                        @method('PATCH')

                                        <button type="submit" class="btn btn-secondary">
                                            {{ $item->is_active ? 'Deactivate' : 'Activate' }}
                                        </button>
                                    </form>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="9" class="empty-table">
                                No catalogue items found.
                            </td>
                        </tr>
                    @endforelse
                </tbody>

            </table>

            <div id="PaginationLinks" style="margin-top:12px;">
                {{ $items->links() }}
            </div>

        </div>
    </section>

</div>

<script>
document.querySelectorAll('#PaginationLinks a').forEach(function (link) {
    link.classList.add('btn');
});
</script>

@endsection
