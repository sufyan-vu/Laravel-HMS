
@extends('layouts.app')

@section('title', 'Individual Assets')
@section('topbar-title', 'Inventory / Individual Assets')

@section('content')

<div class="page-content">

    @if(session('success'))
        <div style="padding:10px; background:#e6f4ea; margin-bottom:12px;">
            {{ session('success') }}
        </div>
    @endif

    @if(session('error'))
        <div style="padding:10px; background:#fde8e8; margin-bottom:12px;">
            {{ session('error') }}
        </div>
    @endif

    <section class="content-section">
        <div class="panel-heading"
             style="display:flex; justify-content:space-between; align-items:center; flex-wrap:nowrap; gap:10px;">

            <span style="white-space:nowrap;">Individual Assets</span>

            @if(auth()->user()->hasPermission('inventory.create'))
                <div style="display:inline-flex; align-items:center; flex:0 0 auto; white-space:nowrap;">
                    <a href="{{ route('inventory.assets.create') }}"
                       class="btn btn-primary"
                       style="display:inline-flex; align-items:center; justify-content:center; width:auto; white-space:nowrap; flex-shrink:0;">
                        Register Asset
                    </a>
                </div>
            @endif

        </div>

        <div class="panel-body">

            <form method="GET" action="{{ route('inventory.assets.index') }}">

                <table class="account-table">

                    <tr>
                        <th style="width:20%;">Search</th>
                        <td style="padding:0;">
                            <input type="text"
                                   name="search"
                                   class="w-100"
                                   value="{{ request('search') }}"
                                   placeholder="Barcode, serial number or item name">
                        </td>

                        <th style="width:20%;">Location</th>
                        <td style="padding:0;">
                            <select name="location_id" class="w-100">
                                <option value="">All Locations</option>
                                @foreach($locations as $location)
                                    <option value="{{ $location->id }}"
                                        {{ request('location_id') == $location->id ? 'selected' : '' }}>
                                        {{ $location->name }}
                                    </option>
                                @endforeach
                            </select>
                        </td>
                    </tr>

                    <tr>
                        <th>Department</th>
                        <td style="padding:0;">
                            <select name="department_id" class="w-100">
                                <option value="">All Departments</option>
                                @foreach($departments as $department)
                                    <option value="{{ $department->id }}"
                                        {{ request('department_id') == $department->id ? 'selected' : '' }}>
                                        {{ $department->name }}
                                    </option>
                                @endforeach
                            </select>
                        </td>

                        <th>Condition</th>
                        <td style="padding:0;">
                            <select name="condition" class="w-100">
                                <option value="">All Conditions</option>
                                <option value="good" {{ request('condition') === 'good' ? 'selected' : '' }}>Good</option>
                                <option value="fair" {{ request('condition') === 'fair' ? 'selected' : '' }}>Fair</option>
                                <option value="damaged" {{ request('condition') === 'damaged' ? 'selected' : '' }}>Damaged</option>
                                <option value="non_functional" {{ request('condition') === 'non_functional' ? 'selected' : '' }}>Non-functional</option>
                            </select>
                        </td>
                    </tr>

                    <tr>
                        <th>Status</th>
                        <td style="padding:0;">
                            <select name="status" class="w-100">
                                <option value="">All Statuses</option>
                                <option value="active" {{ request('status') === 'active' ? 'selected' : '' }}>Active</option>
                                <option value="in_repair" {{ request('status') === 'in_repair' ? 'selected' : '' }}>In Repair</option>
                                <option value="retired" {{ request('status') === 'retired' ? 'selected' : '' }}>Retired</option>
                                <option value="lost" {{ request('status') === 'lost' ? 'selected' : '' }}>Lost</option>
                            </select>
                        </td>

                        <td colspan="2" style="padding:0; text-align:right;">
                            <button type="submit" class="btn btn-primary">Filter</button>
                            <a href="{{ route('inventory.assets.index') }}" class="btn btn-secondary">Clear</a>
                        </td>
                    </tr>

                </table>

            </form>

        </div>
    </section>

    <section class="content-section">
        <div class="panel-heading">Registered Assets</div>

        <div class="panel-body">

            <table class="table-compact" style="font-size:12px;">

                <thead>
                    <tr>
                        <th>Barcode</th>
                        <th>Item</th>
                        <th>Location</th>
                        <th>Department</th>
                        <th>Condition</th>
                        <th>Status</th>
                        <th>Actions</th>
                    </tr>
                </thead>

                <tbody>
                    @forelse($assets as $asset)
                        <tr>
                            <td style="padding:0;display:flex;align-items:center;justify-content:center;">
                                <img src="{{ route('inventory.assets.barcode.image', $asset) }}"
                                    alt="Barcode {{ $asset->barcode }}"
                                    style="width:100%; height:50px;object-fit:contain;">
                                
                            </td>

                            <td title="{{ $asset->inventoryItem?->name }}">
                                {{ \Illuminate\Support\Str::limit($asset->inventoryItem?->name ?? 'N/A', 30) }}
                            </td>

                            <td title="{{ $asset->location?->name }}">
                                {{ \Illuminate\Support\Str::limit($asset->location?->name ?? 'Not assigned', 25) }}
                            </td>

                            <td title="{{ $asset->department?->name }}">
                                {{ \Illuminate\Support\Str::limit($asset->department?->name ?? 'Not assigned', 25) }}
                            </td>

                            <td>
                                {{ ucwords(str_replace('_', ' ', $asset->condition)) }}
                            </td>

                            <td>
                                {{ ucwords(str_replace('_', ' ', $asset->status)) }}
                            </td>

                            <td style="padding:0; white-space:nowrap;">
                                <a href="{{ route('inventory.assets.show', $asset) }}"
                                   class="btn btn-secondary">
                                    View
                                </a>

                                @if(auth()->user()->hasPermission('inventory.update'))
                                    <a href="{{ route('inventory.assets.edit', $asset) }}"
                                       class="btn btn-secondary">
                                        Edit
                                    </a>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="7" class="empty-table">
                                No individual assets registered yet.
                            </td>
                        </tr>
                    @endforelse
                </tbody>

            </table>

            <div id="PaginationLinks" style="margin-top:12px;">
                {{ $assets->links() }}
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
