
@extends('layouts.app')

@section('title', 'Asset Details')
@section('topbar-title', 'Inventory / Asset Details')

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

            <span style="white-space:nowrap;">Asset Information</span>

            <div style="display:flex; align-items:center; justify-content:flex-end; gap:6px; flex-wrap:nowrap; white-space:nowrap; flex:0 0 auto;">

                @if(auth()->user()->hasPermission('inventory.transfer'))
                    <a href="{{ route('inventory.assets.move', $asset) }}"
                       class="btn btn-secondary"
                       style="white-space:nowrap; flex-shrink:0;">
                        Transfer Asset
                    </a>
                @endif

                @if(auth()->user()->hasPermission('inventory.update'))
                    <a href="{{ route('inventory.assets.edit', $asset) }}"
                       class="btn btn-secondary"
                       style="white-space:nowrap; flex-shrink:0;">
                        Edit Asset
                    </a>
                @endif

                <a href="{{ route('inventory.assets.index') }}"
                   class="btn btn-secondary"
                   style="white-space:nowrap; flex-shrink:0;">
                    Back to Assets
                </a>

            </div>

        </div>

        <div class="panel-body">

            <table class="account-table">

                <tr>
                    <th style="width:20%;">Asset Barcode</th>
                    <td colspan="3">
                        <strong style="font-family:monospace; letter-spacing:2px;">
                            {{ $asset->barcode }}
                        </strong>
                    </td>
                </tr>

                <tr>
                    <th style="width:20%;">Catalogue Item</th>
                    <td>{{ $asset->inventoryItem->name }}</td>

                    <th style="width:20%;">Item Code</th>
                    <td>{{ $asset->inventoryItem->code }}</td>
                </tr>

                <tr>
                    <th>Category</th>
                    <td>{{ $asset->inventoryItem->category->name }}</td>

                    <th>Manufacturer Serial Number</th>
                    <td>{{ $asset->serial_number ?: 'Not provided' }}</td>
                </tr>

                <tr>
                    <th>Location</th>
                    <td>{{ $asset->location?->name ?? 'Not assigned' }}</td>

                    <th>Department</th>
                    <td>{{ $asset->department?->name ?? 'Not assigned' }}</td>
                </tr>

                <tr>
                    <th>Condition</th>
                    <td>{{ ucwords(str_replace('_', ' ', $asset->condition)) }}</td>

                    <th>Status</th>
                    <td>{{ ucwords(str_replace('_', ' ', $asset->status)) }}</td>
                </tr>

                <tr>
                    <th>Purchase Date</th>
                    <td>{{ $asset->purchase_date?->format('d M Y') ?? 'Not provided' }}</td>

                    <th>Warranty Expiry</th>
                    <td>{{ $asset->warranty_expiry?->format('d M Y') ?? 'Not provided' }}</td>
                </tr>

                <tr>
                    <th>Registered By</th>
                    <td colspan="3">{{ $asset->registeredBy?->name ?? 'Unknown' }}</td>
                </tr>

                <tr>
                    <th>Notes</th>
                    <td colspan="3">{{ $asset->notes ?: 'None' }}</td>
                </tr>

            </table>

            <div style="margin-top:12px; text-align:right;">
                <button type="button"
                        class="btn btn-secondary"
                        onclick="window.print()">
                    Print This Page
                </button>
            </div>

        </div>
    </section>

    <section class="content-section">

        <div class="panel-heading">Movement History</div>

        <div class="panel-body">

            @if($asset->movements->isEmpty())
                <div class="empty-table">
                    No movement history is available for this asset.
                </div>
            @else

                <table class="table-compact" style="font-size:12px;">

                    <thead>
                        <tr>
                            <th>Date & Time</th>
                            <th>Previous Location</th>
                            <th>New Location</th>
                            <th>Previous Department</th>
                            <th>New Department</th>
                            <th>Reason / Remarks</th>
                            <th>Moved By</th>
                        </tr>
                    </thead>

                    <tbody>
                        @foreach($asset->movements as $movement)
                            <tr>
                                <td>
                                    {{ $movement->moved_at?->format('d M Y, h:i A') }}
                                </td>

                                <td title="{{ $movement->fromLocation?->name }}">
                                    {{ \Illuminate\Support\Str::limit($movement->fromLocation?->name ?? 'Not assigned', 25) }}
                                </td>

                                <td title="{{ $movement->toLocation?->name }}">
                                    {{ \Illuminate\Support\Str::limit($movement->toLocation?->name ?? 'Not assigned', 25) }}
                                </td>

                                <td title="{{ $movement->fromDepartment?->name }}">
                                    {{ \Illuminate\Support\Str::limit($movement->fromDepartment?->name ?? 'Not assigned', 25) }}
                                </td>

                                <td title="{{ $movement->toDepartment?->name }}">
                                    {{ \Illuminate\Support\Str::limit($movement->toDepartment?->name ?? 'Not assigned', 25) }}
                                </td>

                                <td title="{{ $movement->reason }} {{ $movement->notes }}">
                                    {{ \Illuminate\Support\Str::limit($movement->reason ?? '-', 30) }}

                                    @if($movement->notes)
                                        <div class="text-muted">
                                            {{ \Illuminate\Support\Str::limit($movement->notes, 45) }}
                                        </div>
                                    @endif
                                </td>

                                <td>{{ $movement->movedBy?->name ?? 'Unknown' }}</td>
                            </tr>
                        @endforeach
                    </tbody>

                </table>

            @endif

        </div>
    </section>

    <section class="content-section">

        <div class="panel-heading">Asset Barcode</div>

        <div class="panel-body" style="text-align:center;">

            <img src="{{ route('inventory.assets.barcode.image', $asset) }}"
                 alt="Barcode {{ $asset->barcode }}"
                 style="max-width:350px; width:100%; height:85px; object-fit:contain;">

            <div style="font-family:monospace; margin-top:5px;">
                {{ $asset->barcode }}
            </div>

            <div style="margin-top:10px;">
                <a href="{{ route('inventory.assets.barcode.print', $asset) }}"
                   target="_blank"
                   class="btn btn-primary">
                    Print Barcode Label
                </a>
            </div>

        </div>

    </section>

</div>

<style>
@media print {
    .sidebar,
    .topbar,
    a,
    button {
        display: none !important;
    }

    .main-area {
        margin: 0 !important;
    }

    .page-content {
        padding: 0 !important;
    }
}
</style>

@endsection
