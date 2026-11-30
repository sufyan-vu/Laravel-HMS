
@extends('layouts.app')

@section('title', 'Transfer Asset')
@section('topbar-title', 'Inventory / Transfer Asset')

@section('content')

<div class="page-content">

    <section class="content-section">
        <div class="panel-heading"
             style="display:flex; justify-content:space-between; align-items:center; flex-wrap:nowrap; gap:10px;">

            <span style="white-space:nowrap;">Transfer Asset</span>

            <div style="display:inline-flex; align-items:center; flex:0 0 auto; white-space:nowrap;">
                <a href="{{ route('inventory.assets.show', $asset) }}"
                   class="btn btn-secondary"
                   style="display:inline-flex; align-items:center; justify-content:center; width:auto; white-space:nowrap; flex-shrink:0;">
                    Back to Asset
                </a>
            </div>

        </div>

        <div class="panel-body">

            <table class="account-table" style="margin-bottom:12px;">
                <tr>
                    <th style="width:20%;">Catalogue Item</th>
                    <td>{{ $asset->inventoryItem->name }}</td>

                    <th style="width:20%;">Barcode</th>
                    <td>{{ $asset->barcode }}</td>
                </tr>
            </table>

            <div class="panel-heading">Current Assignment</div>

            <table class="account-table" style="margin-bottom:15px;">
                <tr>
                    <th style="width:20%;">Current Location</th>
                    <td>{{ $asset->location?->name ?? 'Not assigned' }}</td>

                    <th style="width:20%;">Current Department</th>
                    <td>{{ $asset->department?->name ?? 'Not assigned' }}</td>
                </tr>
            </table>

            <form method="POST"
                  action="{{ route('inventory.assets.move.store', $asset) }}">
                @csrf

                @if($errors->any())
                    <div style="padding:10px; background:#fde8e8; margin-bottom:12px;">
                        <ul style="margin:0; padding-left:20px;">
                            @foreach($errors->all() as $error)
                                <li>{{ $error }}</li>
                            @endforeach
                        </ul>
                    </div>
                @endif

                <div class="panel-heading">New Assignment</div>

                <table class="account-table">

                    <tr>
                        <th style="width:20%;">Destination Location</th>
                        <td style="padding:0;">
                            <select name="location_id" id="location_id" class="w-100">
                                <option value="">Not assigned</option>

                                @foreach($locations as $location)
                                    <option value="{{ $location->id }}"
                                        {{ (string) old('location_id', $asset->location_id) === (string) $location->id ? 'selected' : '' }}>
                                        {{ $location->name }} ({{ ucfirst($location->type) }})
                                    </option>
                                @endforeach
                            </select>
                        </td>

                        <th style="width:20%;">Destination Department</th>
                        <td style="padding:0;">
                            <select name="department_id" id="department_id" class="w-100">
                                <option value="">Not assigned</option>

                                @foreach($departments as $department)
                                    <option value="{{ $department->id }}"
                                        {{ (string) old('department_id', $asset->department_id) === (string) $department->id ? 'selected' : '' }}>
                                        {{ $department->name }}
                                    </option>
                                @endforeach
                            </select>
                        </td>
                    </tr>

                    <tr>
                        <th>Transfer Reason *</th>
                        <td colspan="3" style="padding:0;">
                            <select name="reason" id="reason" class="w-100" required>
                                <option value="">Select reason</option>

                                @foreach([
                                    'Department requirement',
                                    'Room relocation',
                                    'Maintenance requirement',
                                    'Administrative instruction',
                                    'Temporary transfer',
                                    'Other'
                                ] as $reason)
                                    <option value="{{ $reason }}"
                                        {{ old('reason') === $reason ? 'selected' : '' }}>
                                        {{ $reason }}
                                    </option>
                                @endforeach
                            </select>
                        </td>
                    </tr>

                    <tr>
                        <th>Additional Remarks</th>
                        <td colspan="3" style="padding:0;">
                            <textarea name="notes"
                                      id="notes"
                                      class="w-100"
                                      rows="3"
                                      placeholder="Optional transfer details">{{ old('notes') }}</textarea>
                        </td>
                    </tr>

                </table>

                <div style="display:flex; justify-content:flex-end; align-items:center; flex-wrap:nowrap; gap:6px; margin-top:12px;">
                    <a href="{{ route('inventory.assets.show', $asset) }}"
                       class="btn btn-secondary">
                        Cancel
                    </a>

                    <button type="submit"
                            class="btn btn-primary"
                            onclick="return confirm('Confirm this asset transfer?')">
                        Confirm Transfer
                    </button>
                </div>

            </form>

        </div>
    </section>

</div>

@endsection
