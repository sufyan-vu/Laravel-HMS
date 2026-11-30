
@extends('layouts.app')

@section('title', 'Complaint Details')
@section('topbar-title', 'Complaint Details')

@section('content')

@include('maintenance.partials.styles')

@php
    $formatDate = function ($date) {
        return $date ? $date->format('d M Y, h:i A') : '—';
    };

    $assignment = $maintenanceRequest->activeAssignment;
    $asset = $maintenanceRequest->asset;
@endphp

<div class="page-content">

    {{-- COMPLAINT SUMMARY --}}
    <section class="content-section">

        <div class="panel-heading panel-heading-actions">
            <span>
                Complaint Summary — {{ $maintenanceRequest->reference_number }}
            </span>

            <span>
                <a href="{{ route('maintenance.receipt', $maintenanceRequest) }}"
                   target="_blank"
                   class="btn btn-primary">
                    Print Receipt
                </a>

                <a href="{{ route('maintenance.requests.index') }}"
                   class="btn btn-secondary">
                    Back to Register
                </a>
            </span>
        </div>

        <div class="panel-body">

            <table class="data-table">
                <tbody>
                    <tr>
                        <th>Reference Number</th>
                        <td>{{ $maintenanceRequest->reference_number }}</td>

                        <th>Submitted</th>
                        <td>{{ $formatDate($maintenanceRequest->submitted_at) }}</td>
                    </tr>

                    <tr>
                        <th>Complaint</th>
                        <td colspan="3">
                            {{ $maintenanceRequest->title }}
                        </td>
                    </tr>

                    <tr>
                        <th>Priority</th>
                        <td>
                            {{ ucfirst($maintenanceRequest->priority) }}
                        </td>

                        <th>Status</th>
                        <td style="padding:0;">
                            <span class="status status-{{ $maintenanceRequest->status }}"
                                  style="display:block; width:100%; height:100%; text-align:center;">
                                {{ ucfirst(str_replace('_', ' ', $maintenanceRequest->status)) }}
                            </span>
                        </td>
                    </tr>
                </tbody>
            </table>

        </div>
    </section>


    {{-- COMPLAINT INFORMATION --}}
    <section class="content-section">

        <div class="panel-heading">
            Complaint Information
        </div>

        <div class="panel-body">

            <table class="data-table">
                <tbody>
                    <tr>
                        <th style="width:25%;">Issue Type</th>
                        <td>{{ $maintenanceRequest->issue_type ?? '—' }}</td>
                    </tr>

                    <tr>
                        <th>Description</th>
                        <td style="white-space:pre-wrap;">{{ $maintenanceRequest->description }}</td>
                    </tr>
                </tbody>
            </table>

        </div>
    </section>


    {{-- REPORTING INFORMATION --}}
    <section class="content-section">

        <div class="panel-heading">
            Reporting Information
        </div>

        <div class="panel-body">

            <table class="data-table">
                <tbody>
                    <tr>
                        <th style="width:25%;">Reported By</th>
                        <td>{{ $maintenanceRequest->reporter?->name ?? '—' }}</td>
                    </tr>

                    <tr>
                        <th>Employee ID</th>
                        <td>{{ $maintenanceRequest->reporter?->employee_id ?? '—' }}</td>
                    </tr>

                    <tr>
                        <th>Reporting Department</th>
                        <td>{{ $maintenanceRequest->department?->name ?? '—' }}</td>
                    </tr>

                    <tr>
                        <th>Location</th>
                        <td>{{ $maintenanceRequest->location?->name ?? '—' }}</td>
                    </tr>
                </tbody>
            </table>

        </div>
    </section>


    {{-- REGISTERED ASSET --}}
    @if($asset)

        <section class="content-section">

            <div class="panel-heading">
                Registered Asset
            </div>

            <div class="panel-body">

                <table class="data-table">
                    <tbody>
                        <tr>
                            <th style="width:25%;">Asset Barcode</th>
                            <td>{{ $asset->barcode ?? '—' }}</td>
                        </tr>

                        <tr>
                            <th>Asset Name</th>
                            <td>{{ $asset->inventoryItem?->name ?? '—' }}</td>
                        </tr>

                        <tr>
                            <th>Serial Number</th>
                            <td>{{ $asset->serial_number ?? '—' }}</td>
                        </tr>
                    </tbody>
                </table>

            </div>
        </section>

    @endif


    {{-- PHOTOGRAPHS --}}
    <section class="content-section">

        <div class="panel-heading">
            Complaint Photographs &amp; Evidence
        </div>

        <div class="panel-body">

            @if($maintenanceRequest->photos->isNotEmpty())

                <div class="photo-grid"
                     style="display:flex; flex-wrap:wrap; align-items:flex-start; gap:10px;">

                    @foreach($maintenanceRequest->photos as $photo)

                        <div class="photo-card"
                             style="width:145px; flex:0 0 145px;">

                            <a href="{{ route('maintenance.photos.show', [
                                $maintenanceRequest->id,
                                $photo->id
                            ]) }}"
                               target="_blank"
                               style="display:block; width:110px; height:85px;">

                                <img
                                    src="{{ route('maintenance.photos.show', [
                                        $maintenanceRequest->id,
                                        $photo->id
                                    ]) }}"
                                    alt="Maintenance evidence"
                                    style="display:block; width:110px; height:85px; object-fit:contain; border:1px solid #d9dee3; padding:3px; background:#fff;"
                                >
                            </a>

                            <p style="margin:5px 0 2px;">
                                <strong>
                                    {{ ucfirst(str_replace('_', ' ', $photo->photo_type)) }}
                                </strong>
                            </p>
<!-- 
                            <p title="{{ $photo->caption ?: $photo->original_filename }}"
                               style="margin:2px 0;">
                                {{ \Illuminate\Support\Str::limit(
                                    $photo->caption ?: ($photo->original_filename ?? 'Photograph'),
                                    65
                                ) }}
                            </p>
 -->
                            <!-- <p style="margin:2px 0;">
                                Uploaded: {{ $formatDate($photo->uploaded_at) }}
                            </p> -->

                            <p style="margin:2px 0;">
                                By: {{ $photo->uploader?->name ?? '—' }}
                            </p>

                        </div>

                    @endforeach

                </div>

            @else

                <div class="empty-table">
                    No photographs have been attached to this complaint.
                </div>

            @endif

        </div>
    </section>


    {{-- CURRENT ASSIGNMENT --}}
    <section class="content-section">

        <div class="panel-heading">
            Current Assignment &amp; Responsibility
        </div>

        <div class="panel-body">

            @if($assignment)

                <table class="data-table">
                    <tbody>
                        <tr>
                            <th style="width:25%;">Assigned Department</th>
                            <td>{{ $assignment->department?->name ?? '—' }}</td>
                        </tr>

                        <tr>
                            <th>Assigned Technician</th>
                            <td>{{ $assignment->assignedTo?->name ?? '—' }}</td>
                        </tr>

                        <tr>
                            <th>Assigned By</th>
                            <td>{{ $assignment->assignedBy?->name ?? '—' }}</td>
                        </tr>

                        <tr>
                            <th>Assignment Date</th>
                            <td>{{ $formatDate($assignment->assigned_at) }}</td>
                        </tr>

                        <tr>
                            <th>Deadline</th>
                            <td>{{ $formatDate($assignment->deadline_at) }}</td>
                        </tr>

                        <tr>
                            <th>Acknowledged At</th>
                            <td>{{ $formatDate($assignment->acknowledged_at) }}</td>
                        </tr>

                        <tr>
                            <th>Assignment Remarks</th>
                            <td>{{ $assignment->assignment_remarks ?: '—' }}</td>
                        </tr>
                    </tbody>
                </table>

            @else

                <div class="empty-table">
                    This complaint has not yet been assigned to a maintenance technician.
                </div>

            @endif

        </div>
    </section>


    {{-- ASSIGNMENT HISTORY --}}
    <section class="content-section">

        <div class="panel-heading">
            Assignment History
        </div>

        <div class="panel-body">

            <div class="table-wrapper">

                <table class="table-compact" style="font-size:12px;">
                    <thead>
                        <tr>
                            <th>Department</th>
                            <th>Assigned To</th>
                            <th>Assigned By</th>
                            <th>Assigned Date</th>
                            <th>Deadline</th>
                            <th>Acknowledged</th>
                            <th>Released</th>
                        </tr>
                    </thead>

                    <tbody>

                        @forelse($maintenanceRequest->assignments as $history)

                            <tr>
                                <td title="{{ $history->department?->name }}">
                                    {{ \Illuminate\Support\Str::limit($history->department?->name ?? '—', 25) }}
                                </td>

                                <td title="{{ $history->assignedTo?->name }}">
                                    {{ \Illuminate\Support\Str::limit($history->assignedTo?->name ?? '—', 25) }}
                                </td>

                                <td title="{{ $history->assignedBy?->name }}">
                                    {{ \Illuminate\Support\Str::limit($history->assignedBy?->name ?? '—', 25) }}
                                </td>

                                <td>{{ $formatDate($history->assigned_at) }}</td>
                                <td>{{ $formatDate($history->deadline_at) }}</td>
                                <td>{{ $formatDate($history->acknowledged_at) }}</td>
                                <td>{{ $formatDate($history->released_at) }}</td>
                            </tr>

                        @empty

                            <tr>
                                <td colspan="7" class="empty-table">
                                    No assignment history available.
                                </td>
                            </tr>

                        @endforelse

                    </tbody>
                </table>

            </div>

        </div>
    </section>


    {{-- COMPLAINT ACTIVITY & WORK HISTORY --}}
    <section class="content-section">

        <div class="panel-heading">
            Complaint Activity &amp; Work History
        </div>

        <div class="panel-body">

            <div class="table-wrapper">

                <table class="table-compact" style="font-size:12px;">
                    <thead>
                        <tr>
                            <th>Activity</th>
                            <th>Performed By</th>
                            <th>Date &amp; Time</th>
                            <th>Status Change</th>
                            <th>Remarks</th>
                            <th>Action Taken</th>
                        </tr>
                    </thead>

                    <tbody>

                        @forelse($maintenanceRequest->updates as $update)

                            <tr>
                                <td title="{{ ucwords(str_replace('_', ' ', $update->event_type)) }}">
                                    {{ \Illuminate\Support\Str::limit(
                                        ucwords(str_replace('_', ' ', $update->event_type)),
                                        35
                                    ) }}
                                </td>

                                <td title="{{ $update->user?->name ?? 'System' }}">
                                    {{ \Illuminate\Support\Str::limit($update->user?->name ?? 'System', 25) }}
                                </td>

                                <td style="white-space:nowrap;">
                                    {{ $formatDate($update->created_at) }}
                                </td>

                                <td style="white-space:nowrap;">
                                    @if($update->old_status || $update->new_status)
                                        {{ $update->old_status
                                            ? ucfirst(str_replace('_', ' ', $update->old_status))
                                            : 'Initial' }}
                                        &rarr;
                                        {{ $update->new_status
                                            ? ucfirst(str_replace('_', ' ', $update->new_status))
                                            : '—' }}
                                    @else
                                        —
                                    @endif
                                </td>

                                <td title="{{ $update->remarks }}">
                                    {{ \Illuminate\Support\Str::limit($update->remarks ?: '—', 65) }}
                                </td>

                                <td title="{{ $update->action_taken }}">
                                    {{ \Illuminate\Support\Str::limit($update->action_taken ?: '—', 65) }}
                                </td>
                            </tr>

                        @empty

                            <tr>
                                <td colspan="6" class="empty-table">
                                    No activity history available.
                                </td>
                            </tr>

                        @endforelse

                    </tbody>
                </table>

            </div>

        </div>
    </section>


    {{-- VERIFICATION AND CLOSURE --}}
    @if($maintenanceRequest->verified_at || $maintenanceRequest->closed_at)

        <section class="content-section">

            <div class="panel-heading">
                Verification &amp; Closure
            </div>

            <div class="panel-body">

                <table class="data-table">
                    <tbody>

                        @if($maintenanceRequest->verified_at)

                            <tr>
                                <th style="width:25%;">Verified By</th>
                                <td>{{ $maintenanceRequest->verifier?->name ?? '—' }}</td>
                            </tr>

                            <tr>
                                <th>Verified At</th>
                                <td>{{ $formatDate($maintenanceRequest->verified_at) }}</td>
                            </tr>

                        @endif

                        @if($maintenanceRequest->closed_at)

                            <tr>
                                <th>Closed By</th>
                                <td>{{ $maintenanceRequest->closer?->name ?? '—' }}</td>
                            </tr>

                            <tr>
                                <th>Closed At</th>
                                <td>{{ $formatDate($maintenanceRequest->closed_at) }}</td>
                            </tr>

                            <tr>
                                <th>Closure Remarks</th>
                                <td>{{ $maintenanceRequest->closure_remarks ?: '—' }}</td>
                            </tr>

                        @endif

                    </tbody>
                </table>

            </div>
        </section>

    @endif

    @include('maintenance.partials.assignment-actions')

</div>

@endsection
