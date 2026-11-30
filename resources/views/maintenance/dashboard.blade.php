
@extends('layouts.app')

@section('title', 'Maintenance Dashboard')
@section('topbar-title', 'Maintenance Dashboard')

@section('content')

@include('maintenance.partials.styles')

<div class="page-content">

    {{-- COMPLAINT SUMMARY --}}
    <section class="content-section">

        <div class="panel-heading panel-heading-actions" style="padding:5px;">
            <span>Complaint Summary</span>

            <a href="{{ route('maintenance.requests.index') }}"
               class="btn btn-primary">
                View Complaint Register
            </a>
        </div>

        <div class="panel-body">

            <table class="data-table">
                <tbody>

                    <tr>
                        <th>Total Complaints</th>
                        <td>
                            <a href="{{ route('maintenance.requests.index') }}">
                                <strong>{{ $counts['total'] }}</strong>
                            </a>
                        </td>

                        <th>Submitted</th>
                        <td>{{ $counts['submitted'] }}</td>
                    </tr>

                    <tr>
                        <th>Assigned</th>
                        <td>{{ $counts['assigned'] }}</td>

                        <th>In Progress</th>
                        <td>{{ $counts['in_progress'] }}</td>
                    </tr>

                    <tr>
                        <th>Awaiting Verification</th>
                        <td>{{ $counts['awaiting_verification'] }}</td>

                        <th>Closed</th>
                        <td>{{ $counts['closed'] }}</td>
                    </tr>

                </tbody>
            </table>

        </div>
    </section>


    {{-- RECENT COMPLAINTS --}}
    <section class="content-section">

        <div class="panel-heading panel-heading-actions" style="padding:5px;">
            <span>Recent Maintenance Complaints</span>

            <a href="{{ route('maintenance.requests.index') }}"
               class="btn btn-secondary">
                View All
            </a>
        </div>

        <div class="panel-body">

            <div class="table-wrapper">

                <table class="table-compact" style="font-size:12px;">

                    <thead>
                        <tr>
                            <th>Reference</th>
                            <th>Complaint</th>
                            <th>Department</th>
                            <th>Location</th>
                            <th>Priority</th>
                            <th>Status</th>
                            <th>Submitted</th>
                        </tr>
                    </thead>

                    <tbody>

                        @forelse($recentRequests as $item)

                            <tr>

                                <td>
                                    <a href="{{ route('maintenance.requests.show', $item) }}"
                                       title="{{ $item->reference_number }}">
                                        {{ $item->reference_number }}
                                    </a>
                                </td>

                                <td title="{{ $item->title }}">
                                    {{ \Illuminate\Support\Str::limit($item->title, 35) }}
                                </td>

                                <td title="{{ $item->department?->name }}">
                                    {{ \Illuminate\Support\Str::limit($item->department?->name ?? '—', 22) }}
                                </td>

                                <td title="{{ $item->location?->name }}">
                                    {{ \Illuminate\Support\Str::limit($item->location?->name ?? '—', 22) }}
                                </td>

                                <td>
                                    <span class="priority priority-{{ $item->priority }}">
                                        {{ ucfirst($item->priority) }}
                                    </span>
                                </td>

                                <td>
                                    <span class="status status-{{ $item->status }}">
                                        {{ ucfirst(str_replace('_', ' ', $item->status)) }}
                                    </span>
                                </td>

                                <td>
                                    {{ $item->submitted_at?->format('d M Y, h:i A') ?? '—' }}
                                </td>

                            </tr>

                        @empty

                            <tr>
                                <td colspan="7" class="empty-table">
                                    No maintenance complaints found.
                                </td>
                            </tr>

                        @endforelse

                    </tbody>

                </table>

            </div>

        </div>
    </section>

</div>

@endsection
