
@extends('layouts.app')

@section('title', 'Maintenance Complaints')
@section('topbar-title', 'Maintenance Complaints')

@section('content')

@include('maintenance.partials.styles')

<div class="page-content">

    {{-- SEARCH AND FILTERS --}}
    <section class="content-section">

        <div class="panel-heading">
            Search Maintenance Complaints
        </div>

        <div class="panel-body">

            <form method="GET"
                  action="{{ route('maintenance.requests.index') }}">

                <table class="data-table account-table">
                    <tbody>

                        <tr>
                            <th>Search</th>
                            <td style="padding:0;">
                                <input
                                    type="text"
                                    name="search"
                                    id="search"
                                    value="{{ request('search') }}"
                                    placeholder="Reference number, complaint or reporter"
                                    class="w-100"
                                >
                            </td>
                        </tr>

                        <tr>
                            <th>Status</th>
                            <td style="padding:0;">
                                <select name="status" id="status" class="w-100">
                                    <option value="">All Statuses</option>

                                    @foreach([
                                        'submitted',
                                        'assigned',
                                        'acknowledged',
                                        'in_progress',
                                        'awaiting_verification',
                                        'verified',
                                        'closed',
                                        'rejected',
                                        'cancelled'
                                    ] as $status)
                                        <option value="{{ $status }}"
                                            @selected(request('status') === $status)>
                                            {{ ucfirst(str_replace('_', ' ', $status)) }}
                                        </option>
                                    @endforeach
                                </select>
                            </td>
                        </tr>

                        <tr>
                            <th>Priority</th>
                            <td style="padding:0;">
                                <select name="priority" id="priority" class="w-100">
                                    <option value="">All Priorities</option>

                                    @foreach(['low', 'normal', 'high', 'urgent'] as $priority)
                                        <option value="{{ $priority }}"
                                            @selected(request('priority') === $priority)>
                                            {{ ucfirst($priority) }}
                                        </option>
                                    @endforeach
                                </select>
                            </td>
                        </tr>

                        <tr>
                            <th></th>
                            <td style="padding:0;">
                                <button type="submit" class="btn btn-primary">
                                    Apply Filters
                                </button>

                                <a href="{{ route('maintenance.requests.index') }}"
                                   class="btn btn-secondary">
                                    Reset
                                </a>
                            </td>
                        </tr>

                    </tbody>
                </table>

            </form>

        </div>
    </section>


    {{-- COMPLAINT RECORDS --}}
    <section class="content-section">

        <div class="panel-heading panel-heading-actions">
            <span>Complaint Records</span>

            <span style="font-size:12px;font-weight:400;">
                {{ $requests->total() }} record(s) found
            </span>
        </div>

        <div class="panel-body">

            <div class="table-wrapper">

                <table class="table-compact" style="font-size:12px;">

                    <thead>
                        <tr>
                            <th>Reference No.</th>
                            <th>Complaint</th>
                            <th>Department</th>
                            <th>Location</th>
                            <th>Reported By</th>
                            <th>Assigned To</th>
                            <th>Priority</th>
                            <th>Status</th>
                            <th>Submitted</th>
                            <th>Action</th>
                        </tr>
                    </thead>

                    <tbody>

                        @forelse($requests as $item)

                            @php
                                $assignedTo = $item->activeAssignment?->assignedTo?->name
                                    ?? 'Not assigned';
                            @endphp

                            <tr>

                                <td>
                                    <a href="{{ route('maintenance.requests.show', $item) }}"
                                       title="{{ $item->reference_number }}">
                                        <!-- {{ $item->reference_number }} -->
                                    {{ \Illuminate\Support\Str::limit($item->reference_number, 8) }}
                                    
                                    </a>
                                </td>

                                <td title="{{ $item->title }}">
                                    {{ \Illuminate\Support\Str::limit($item->title, 8) }}
                                </td>

                                <td title="{{ $item->department?->name }}">
                                    {{ \Illuminate\Support\Str::limit($item->department?->name ?? '—', 8) }}
                                </td>

                                <td title="{{ $item->location?->name }}">
                                    {{ \Illuminate\Support\Str::limit($item->location?->name ?? '—', 7) }}
                                </td>

                                <td title="{{ $item->reporter?->name }}">
                                    {{ \Illuminate\Support\Str::limit($item->reporter?->name ?? '—', 8) }}
                                </td>

                                <td title="{{ $assignedTo }}">
                                    {{ \Illuminate\Support\Str::limit($assignedTo, 8) }}
                                </td>

                                <td>
                                    <span class="priority priority-{{ $item->priority }}">
                                        {{ ucfirst($item->priority) }}
                                    </span>
                                </td>

                                <td style="padding:0;">
                                    <span class="status-{{ $item->status }}">
                                        {{ ucfirst(str_replace('_', ' ', $item->status)) }}
                                    </span>
                                </td>

                                <td>
                                    {{ $item->submitted_at?->format('d M Y, h:i A') ?? '—' }}
                                </td>

                                <td style="padding:0;">
                                    <a href="{{ route('maintenance.requests.show', $item) }}" style="width:100%;" class="btn">
                                        View
                                    </a>
                                </td>

                            </tr>

                        @empty

                            <tr>
                                <td colspan="10" class="empty-table">
                                    No maintenance complaints match your search.
                                </td>
                            </tr>

                        @endforelse

                    </tbody>

                </table>

            </div>

            @if($requests->hasPages())
                <div style="margin-top:14px;">
                    {{ $requests->links() }}
                </div>
            @endif

        </div>
    </section>

</div>

@endsection
