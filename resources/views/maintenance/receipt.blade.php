@extends('layouts.app')

@section('content')

@php
    $assignment = $maintenanceRequest->activeAssignment;
    $asset = $maintenanceRequest->asset;

    $formatDate = function ($date) {
        return $date ? $date->format('d M Y, h:i A') : '—';
    };

    $locationText = collect($locationPath)
        ->pluck('name')
        ->filter()
        ->implode(' → ');
@endphp

<style>
    .receipt-page {
        max-width: 1050px;
        margin: 0 auto;
        color: #263445;
    }

    .receipt-toolbar {
        display: flex;
        justify-content: space-between;
        align-items: center;
        margin-bottom: 20px;
    }

    .receipt-toolbar h2 {
        margin: 0;
        font-size: 21px;
        font-weight: 600;
    }

    .receipt-btn {
        border: none;
        border-radius: 5px;
        padding: 9px 18px;
        cursor: pointer;
        font-size: 13px;
        font-weight: 600;
    }

    .receipt-btn-print {
        background: #243b55;
        color: #fff;
    }

    .receipt-paper {
        background: #fff;
        border: 1px solid #dce2e8;
        border-radius: 6px;
        padding: 38px;
        box-shadow: 0 2px 10px rgba(0,0,0,.04);
    }

    .receipt-header {
        text-align: center;
        border-bottom: 2px solid #263d56;
        padding-bottom: 18px;
        margin-bottom: 22px;
    }

    .receipt-header h1 {
        font-size: 22px;
        font-weight: 700;
        margin: 0 0 5px;
        color: #20364e;
        text-transform: uppercase;
    }

    .receipt-header p {
        margin: 3px 0;
        color: #586777;
        font-size: 12px;
    }

    .receipt-title {
        text-align: center;
        margin-bottom: 24px;
    }

    .receipt-title h2 {
        font-size: 18px;
        margin: 0 0 8px;
        font-weight: 700;
        text-transform: uppercase;
        letter-spacing: .5px;
    }

    .receipt-reference {
        font-size: 14px;
        font-weight: 700;
        color: #263d56;
    }

    .receipt-meta {
        display: flex;
        justify-content: space-between;
        gap: 15px;
        flex-wrap: wrap;
        border: 1px solid #dce2e8;
        background: #f7f9fb;
        padding: 12px 15px;
        margin-bottom: 22px;
        font-size: 12px;
    }

    .receipt-section {
        margin-top: 24px;
        page-break-inside: avoid;
    }

    .receipt-section h3 {
        font-size: 13px;
        font-weight: 700;
        text-transform: uppercase;
        color: #263d56;
        border-bottom: 1px solid #b9c5d1;
        padding-bottom: 8px;
        margin: 0 0 12px;
        letter-spacing: .3px;
    }

    .receipt-table {
        width: 100%;
        border-collapse: collapse;
        font-size: 12px;
    }

    .receipt-table th,
    .receipt-table td {
        border: 1px solid #dce2e8;
        padding: 9px 11px;
        text-align: left;
        vertical-align: top;
    }

    .receipt-table th {
        width: 22%;
        background: #f5f7f9;
        color: #394b5e;
        font-weight: 600;
    }

    .receipt-description {
        line-height: 1.7;
        white-space: pre-wrap;
    }

    .receipt-status {
        display: inline-block;
        padding: 4px 9px;
        border: 1px solid #aebdca;
        border-radius: 3px;
        font-size: 11px;
        font-weight: 700;
        text-transform: uppercase;
    }

    .receipt-photos {
        display: grid;
        grid-template-columns: repeat(3, minmax(0, 1fr));
        gap: 12px;
    }

    .receipt-photo {
        border: 1px solid #dce2e8;
        padding: 7px;
        page-break-inside: avoid;
    }

    .receipt-photo img {
        display: block;
        width: 100%;
        height: 165px;
        object-fit: contain;
        background: #f4f6f8;
    }

    .receipt-photo p {
        font-size: 11px;
        margin: 7px 0 0;
        color: #586777;
        overflow-wrap: anywhere;
    }

    .receipt-empty {
        font-size: 12px;
        color: #687787;
        padding: 12px;
        background: #f7f9fb;
        border: 1px dashed #cbd4dc;
    }

    .receipt-signatures {
        display: grid;
        grid-template-columns: 1fr 1fr;
        gap: 55px;
        margin-top: 65px;
        page-break-inside: avoid;
    }

    .signature-box {
        border-top: 1px solid #263445;
        padding-top: 9px;
        text-align: center;
        font-size: 12px;
    }

    .receipt-footer {
        border-top: 1px solid #dce2e8;
        margin-top: 35px;
        padding-top: 12px;
        text-align: center;
        color: #687787;
        font-size: 10px;
    }

    @media (max-width: 700px) {
        .receipt-paper {
            padding: 18px;
        }

        .receipt-photos {
            grid-template-columns: repeat(2, minmax(0, 1fr));
        }

        .receipt-table th {
            width: 35%;
        }
    }

    @media print {
        @page {
            size: A4;
            margin: 13mm;
        }

        body * {
            visibility: hidden !important;
        }

        .receipt-print-area,
        .receipt-print-area * {
            visibility: visible !important;
        }

        .receipt-print-area {
            position: absolute !important;
            left: 0 !important;
            top: 0 !important;
            width: 100% !important;
            margin: 0 !important;
            padding: 0 !important;
        }

        .receipt-toolbar {
            display: none !important;
        }

        .receipt-paper {
            border: none;
            border-radius: 0;
            box-shadow: none;
            padding: 0;
        }

        .receipt-photos {
            grid-template-columns: repeat(3, minmax(0, 1fr));
        }

        .receipt-photo img {
            height: 135px;
        }

        .receipt-section,
        .receipt-photo,
        .receipt-signatures {
            page-break-inside: avoid;
        }

        a {
            color: inherit;
            text-decoration: none;
        }
    }
</style>

<div class="receipt-page receipt-print-area">

    <div class="receipt-toolbar">
        <h2>Maintenance Complaint Receipt</h2>

        <button type="button"
                class="receipt-btn receipt-btn-print"
                onclick="window.print()">
            Print Receipt
        </button>
    </div>

    <div class="receipt-paper">

        {{-- HOSPITAL HEADER --}}
        <div class="receipt-header">
            <h1>Hospital Operations System</h1>
            <p>Hospital Maintenance & Facilities Department</p>
            <p>Official Maintenance Complaint Record</p>
        </div>

        {{-- RECEIPT TITLE --}}
        <div class="receipt-title">
            <h2>Maintenance Complaint Receipt</h2>

            <div class="receipt-reference">
                Reference No: {{ $maintenanceRequest->reference_number }}
            </div>
        </div>

        {{-- STATUS AND DATE --}}
        <div class="receipt-meta">
            <div>
                <strong>Submitted:</strong>
                {{ $formatDate($maintenanceRequest->submitted_at) }}
            </div>

            <div>
                <strong>Status:</strong>
                <span class="receipt-status">
                    {{ str_replace('_', ' ', $maintenanceRequest->status) }}
                </span>
            </div>

            <div>
                <strong>Priority:</strong>
                {{ ucfirst($maintenanceRequest->priority) }}
            </div>
        </div>

        {{-- COMPLAINT DETAILS --}}
        <div class="receipt-section">
            <h3>1. Complaint Details</h3>

            <table class="receipt-table">
                <tr>
                    <th>Complaint Title</th>
                    <td>{{ $maintenanceRequest->title }}</td>
                </tr>

                <tr>
                    <th>Issue Type</th>
                    <td>{{ $maintenanceRequest->issue_type }}</td>
                </tr>

                <tr>
                    <th>Description</th>
                    <td class="receipt-description">
                        {{ $maintenanceRequest->description }}
                    </td>
                </tr>

                <tr>
                    <th>Priority</th>
                    <td>{{ ucfirst($maintenanceRequest->priority) }}</td>
                </tr>
            </table>
        </div>

        {{-- REPORTING DETAILS --}}
        <div class="receipt-section">
            <h3>2. Reporting Information</h3>

            <table class="receipt-table">
                <tr>
                    <th>Reported By</th>
                    <td>{{ $maintenanceRequest->reporter?->name ?? '—' }}</td>
                </tr>

                <tr>
                    <th>Employee ID</th>
                    <td>{{ $maintenanceRequest->reporter?->employee_id ?? '—' }}</td>
                </tr>

                <tr>
                    <th>Department</th>
                    <td>{{ $maintenanceRequest->department?->name ?? '—' }}</td>
                </tr>

                <tr>
                    <th>Location</th>
                    <td>
                        {{ $locationText ?: ($maintenanceRequest->location?->name ?? '—') }}
                    </td>
                </tr>
            </table>
        </div>

        {{-- ASSET DETAILS --}}
        @if($asset)
            <div class="receipt-section">
                <h3>3. Registered Asset Information</h3>

                <table class="receipt-table">
                    <tr>
                        <th>Asset Barcode</th>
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
                </table>
            </div>
        @endif

        {{-- ORIGINAL PHOTOGRAPHS --}}
        <div class="receipt-section">
            <h3>
                {{ $asset ? '4.' : '3.' }} Photographs at Complaint Submission
            </h3>

            @if($maintenanceRequest->photos->isNotEmpty())
                <div class="receipt-photos">
                    @foreach($maintenanceRequest->photos as $photo)
                        <div class="receipt-photo">
                            <img
                                src="{{ route('maintenance.photos.show', [
                                    $maintenanceRequest->id,
                                    $photo->id
                                ]) }}"
                                alt="Complaint photograph"
                            >

                            <p>
                                {{ $photo->caption ?: ($photo->original_filename ?? 'Original complaint photograph') }}
                            </p>
                        </div>
                    @endforeach
                </div>
            @else
                <div class="receipt-empty">
                    No photographs were attached at the time of submission.
                </div>
            @endif
        </div>

        {{-- ASSIGNMENT DETAILS --}}
        <div class="receipt-section">
            <h3>
                {{ $asset ? '5.' : '4.' }} Assignment & Responsibility
            </h3>

            @if($assignment)
                <table class="receipt-table">
                    <tr>
                        <th>Assigned Department</th>
                        <td>{{ $assignment->department?->name ?? '—' }}</td>
                    </tr>

                    <tr>
                        <th>Assigned To</th>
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
                </table>
            @else
                <div class="receipt-empty">
                    This complaint is awaiting assignment. The responsible
                    department and technician have not yet been assigned.
                </div>
            @endif
        </div>

        {{-- SIGNATURES --}}
        <div class="receipt-signatures">
            <div class="signature-box">
                Reporting Staff Signature
                <br>
                Name: {{ $maintenanceRequest->reporter?->name ?? '—' }}
            </div>

            <div class="signature-box">
                Receiving / Assigned Staff Signature
                <br>
                Name: {{ $assignment?->assignedTo?->name ?? 'Pending Assignment' }}
            </div>
        </div>

        <div class="receipt-footer">
            This receipt is generated electronically by the Hospital Operations System.
            <br>
            Reference Number: {{ $maintenanceRequest->reference_number }}
        </div>

    </div>
</div>

@endsection
