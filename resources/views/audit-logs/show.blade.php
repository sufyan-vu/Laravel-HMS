
@extends('layouts.app')

@section('title', 'Audit Log Details')
@section('topbar-title', 'Audit Log Details')

@section('content')

<div class="page-content">

    <section class="content-section">

<div class="panel-heading"
     style="display:flex; justify-content:space-between; align-items:center; flex-wrap:nowrap; gap:10px;">
    <span style="white-space:nowrap;">Audit Log Details</span>

    <div style="display:inline-flex; align-items:center; flex:0 0 auto; white-space:nowrap;">
        <a href="{{ route('audit-logs.index') }}"
           class="btn btn-secondary"
           style="display:inline-flex; align-items:center; justify-content:center; width:auto; white-space:nowrap; flex-shrink:0;">
            Back to Audit Logs
        </a>
    </div>
</div>

        <div class="panel-body">

            <table class="account-table">
                <tbody>
                    <tr>
                        <th>Log ID</th>
                        <td>{{ $auditLog->id }}</td>
                    </tr>

                    <tr>
                        <th>Event</th>
                        <td>{{ $auditLog->event }}</td>
                    </tr>

                    <tr>
                        <th>Description</th>
                        <td>{{ $auditLog->description ?? 'N/A' }}</td>
                    </tr>

                    <tr>
                        <th>Performed By</th>
                        <td>{{ $auditLog->user?->name ?? 'Deleted / Unknown User' }}</td>
                    </tr>

                    <tr>
                        <th>Affected Record</th>
                        <td>
                            {{ $auditLog->auditable_type ?? 'N/A' }}
                            @if($auditLog->auditable_id)
                                (ID: {{ $auditLog->auditable_id }})
                            @endif
                        </td>
                    </tr>

                    <tr>
                        <th>Date & Time</th>
                        <td>{{ $auditLog->created_at?->format('d M Y, h:i:s A') ?? 'N/A' }}</td>
                    </tr>

                    <tr>
                        <th>IP Address</th>
                        <td>{{ $auditLog->ip_address ?? 'N/A' }}</td>
                    </tr>

                    <tr>
                        <th>Browser / User Agent</th>
                        <td>{{ $auditLog->user_agent ?? 'N/A' }}</td>
                    </tr>
                </tbody>
            </table>

        </div>
    </section>

    <section class="content-section">

        <div class="panel-heading">
            Record Changes
        </div>

        <div class="panel-body">

            <div style="display:grid; grid-template-columns:repeat(2, minmax(0, 1fr)); gap:12px;">

                <div style="min-width:0;">
                    <div style="font-size:12px; font-weight:600; margin-bottom:7px;">
                        Previous Values
                    </div>

                    <pre style="margin:0; padding:12px; background:#f5f7f9; border:1px solid #d9dee3; font-size:12px; line-height:1.5; white-space:pre-wrap; overflow-wrap:anywhere; overflow-x:auto;">{{ $auditLog->old_values ? json_encode($auditLog->old_values, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE) : 'No previous values recorded.' }}</pre>
                </div>

                <div style="min-width:0;">
                    <div style="font-size:12px; font-weight:600; margin-bottom:7px;">
                        New Values
                    </div>

                    <pre style="margin:0; padding:12px; background:#f5f7f9; border:1px solid #d9dee3; font-size:12px; line-height:1.5; white-space:pre-wrap; overflow-wrap:anywhere; overflow-x:auto;">{{ $auditLog->new_values ? json_encode($auditLog->new_values, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE) : 'No new values recorded.' }}</pre>
                </div>

            </div>

        </div>
    </section>

</div>

@endsection
