
@extends('layouts.app')

@section('title', 'Dashboard')
@section('topbar-title', 'Dashboard')

@section('content')

{{-- ACCOUNT INFORMATION --}}

<section class="dashboard-panel">

    <div class="panel-heading">
        Account Information
    </div>

    <div class="table-wrapper">
        <table class="data-table account-table">
            <tbody>
                <tr>
                    <th>Name</th>
                    <td>{{ $user->name }}</td>
                </tr>

                <tr>
                    <th>Employee ID</th>
                    <td>{{ $user->employee_id ?: '—' }}</td>
                </tr>

                <tr>
                    <th>Designation</th>
                    <td>{{ $user->designation ?: '—' }}</td>
                </tr>

                <tr>
                    <th>Email</th>
                    <td>{{ $user->email }}</td>
                </tr>

                <tr>
                    <th>Phone</th>
                    <td>{{ $user->phone ?: '—' }}</td>
                </tr>

                <tr>
                    <th>Account Status</th>
                    <td>{{ $user->is_active ? 'Active' : 'Inactive' }}</td>
                </tr>
            </tbody>
        </table>
    </div>

</section>


{{-- MAINTENANCE INFORMATION --}}

@if($canViewMaintenance)

    <section class="dashboard-panel">

        <div class="panel-heading">
            Maintenance Overview
        </div>

        <div class="table-wrapper">
            <table class="data-table overview-table">
                <thead>
                    <tr>
                        <th>Status</th>
                        <th>Count</th>
                    </tr>
                </thead>

                <tbody>
                    <tr>
                        <td>Total Requests</td>
                        <td><strong>{{ $maintenanceStats->sum() }}</strong></td>
                    </tr>

                    <tr>
                        <td>Submitted</td>
                        <td>{{ $maintenanceStats->get('submitted', 0) }}</td>
                    </tr>

                    <tr>
                        <td>In Progress</td>
                        <td>{{ $maintenanceStats->get('in_progress', 0) }}</td>
                    </tr>

                    <tr>
                        <td>Pending Verification</td>
                        <td>{{ $maintenanceStats->get('awaiting_verification', 0) }}</td>
                    </tr>

                    <tr>
                        <td>Closed</td>
                        <td>{{ $maintenanceStats->get('closed', 0) }}</td>
                    </tr>
                </tbody>
            </table>
        </div>

    </section>


    {{-- TECHNICIAN TASKS --}}

    @if($isTechnician)

        <section class="dashboard-panel">

            <div class="panel-heading">
                My Assigned Tasks
            </div>

            @if($assignedTasks->isEmpty())

                <div class="empty-state">
                    No active maintenance assignments.
                </div>

            @else

                <div class="table-wrapper">
                    <table class="data-table">

                        <thead>
                            <tr>
                                <th>Reference</th>
                                <th>Title</th>
                                <th>Department</th>
                                <th>Assigned Date</th>
                                <th>Deadline</th>
                                <th>Status</th>
                            </tr>
                        </thead>

                        <tbody>
                            @foreach($assignedTasks as $assignment)

                                @php
                                    $maintenanceRequest = $assignment->maintenanceRequest;
                                @endphp

                                @if($maintenanceRequest)
                                    <tr>
                                        <td>
                                            <a href="{{ route('maintenance.requests.show', $maintenanceRequest) }}">
                                                {{ $maintenanceRequest->reference_number }}
                                            </a>
                                        </td>

                                        <td>{{ $maintenanceRequest->title }}</td>

                                        <td>
                                            {{ $maintenanceRequest->department?->name ?? '—' }}
                                        </td>

                                        <td>
                                            {{ $assignment->assigned_at?->format('d M Y') ?? '—' }}
                                        </td>

                                        <td>
                                            {{ $assignment->deadline_at?->format('d M Y H:i') ?? '—' }}
                                        </td>

                                        <td>
                                            {{ ucfirst(str_replace('_', ' ', $maintenanceRequest->status)) }}
                                        </td>
                                    </tr>
                                @endif

                            @endforeach
                        </tbody>

                    </table>
                </div>

            @endif

        </section>

    @endif


    {{-- RECENT RELEVANT REQUESTS --}}

    @if(!$isTechnician)

        <section class="dashboard-panel">

            <div class="panel-heading">
                Recent Maintenance Requests
            </div>

            @if($recentRequests->isEmpty())

                <div class="empty-state">
                    No maintenance requests found.
                </div>

            @else

                <div class="table-wrapper">
                    <table class="data-table">

                        <thead>
                            <tr>
                                <th>Reference</th>
                                <th>Title</th>
                                <th>Department</th>
                                <th>Priority</th>
                                <th>Status</th>
                                <th>Submitted</th>
                            </tr>
                        </thead>

                        <tbody>
                            @foreach($recentRequests as $maintenanceRequest)

                                <tr>
                                    <td>
                                        <a href="{{ route('maintenance.requests.show', $maintenanceRequest) }}">
                                            {{ $maintenanceRequest->reference_number }}
                                        </a>
                                    </td>

                                    <td>{{ $maintenanceRequest->title }}</td>

                                    <td>
                                        {{ $maintenanceRequest->department?->name ?? '—' }}
                                    </td>

                                    <td>
                                        {{ ucfirst($maintenanceRequest->priority) }}
                                    </td>

                                    <td>
                                        {{ ucfirst(str_replace('_', ' ', $maintenanceRequest->status)) }}
                                    </td>

                                    <td>
                                        {{ $maintenanceRequest->submitted_at?->format('d M Y') ?? '—' }}
                                    </td>
                                </tr>

                            @endforeach
                        </tbody>

                    </table>
                </div>

            @endif

        </section>

    @endif


    {{-- PERSONALLY REPORTED REQUESTS --}}

    @if(!$isTechnician && $myReportedRequests->isNotEmpty())

        <section class="dashboard-panel">

            <div class="panel-heading">
                My Reported Requests
            </div>

            <div class="table-wrapper">
                <table class="data-table">

                    <thead>
                        <tr>
                            <th>Reference</th>
                            <th>Title</th>
                            <th>Department</th>
                            <th>Status</th>
                            <th>Submitted</th>
                        </tr>
                    </thead>

                    <tbody>
                        @foreach($myReportedRequests as $maintenanceRequest)
                            <tr>
                                <td>
                                    <a href="{{ route('maintenance.requests.show', $maintenanceRequest) }}">
                                        {{ $maintenanceRequest->reference_number }}
                                    </a>
                                </td>

                                <td>{{ $maintenanceRequest->title }}</td>

                                <td>
                                    {{ $maintenanceRequest->department?->name ?? '—' }}
                                </td>

                                <td>
                                    {{ ucfirst(str_replace('_', ' ', $maintenanceRequest->status)) }}
                                </td>

                                <td>
                                    {{ $maintenanceRequest->submitted_at?->format('d M Y') ?? '—' }}
                                </td>
                            </tr>
                        @endforeach
                    </tbody>

                </table>
            </div>

        </section>

    @endif

@endif

@endsection
