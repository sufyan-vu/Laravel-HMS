
@extends('layouts.app')

@section('title', 'Audit Logs')
@section('topbar-title', 'Audit Logs')

@section('content')

{{-- Search Audit Logs --}}
<section class="content-section">

    <div class="panel-heading">
        Search Audit Logs
    </div>

    <div class="panel-body">

        <form method="GET" action="{{ route('audit-logs.index') }}">

            <table class="data-table account-table">
                <tbody>

                    <tr>
                        <th>Event</th>
                        <td style="padding:0;">
                            <select name="event" id="event" class="w-100">
                                <option value="">All Events</option>

                                @foreach($events as $event)
                                    <option value="{{ $event }}"
                                        {{ request('event') === $event ? 'selected' : '' }}>
                                        {{ $event }}
                                    </option>
                                @endforeach
                            </select>
                        </td>
                    </tr>

                    <tr>
                        <th>Performed By</th>
                        <td style="padding:0;">
                            <select name="user_id" id="user_id" class="w-100">
                                <option value="">All Users</option>

                                @foreach($users as $user)
                                    <option value="{{ $user->id }}"
                                        {{ (string) request('user_id') === (string) $user->id ? 'selected' : '' }}>
                                        {{ $user->name }} ({{ $user->email }})
                                    </option>
                                @endforeach
                            </select>
                        </td>
                    </tr>

                    <tr>
                        <th>From</th>
                        <td style="padding:0;">
                            <input
                                type="date"
                                name="from"
                                id="from"
                                value="{{ request('from') }}"
                                class="w-100"
                            >
                        </td>
                    </tr>

                    <tr>
                        <th>To</th>
                        <td style="padding:0;">
                            <input
                                type="date"
                                name="to"
                                id="to"
                                value="{{ request('to') }}"
                                class="w-100"
                            >
                        </td>
                    </tr>

                    <tr>
                        <th></th>
                        <td style="padding:0;">
                            <button type="submit" class="btn btn-primary">
                                Apply Filters
                            </button>

                            <a href="{{ route('audit-logs.index') }}"
                               class="btn btn-secondary">
                                Clear
                            </a>
                        </td>
                    </tr>

                </tbody>
            </table>

        </form>

    </div>
</section>


{{-- Audit Records --}}
<section class="content-section">

    <div class="panel-heading">
        Audit Records
    </div>

    <div class="panel-body">

        <div class="records-summary">
            Total matching records:
            <strong>{{ $logs->total() }}</strong>
        </div>

        <div class="table-wrapper">

            <table class="table-compact" style="font-size:12px;">

                <thead>
                    <tr>
                        <th>ID</th>
                        <th>Date &amp; Time</th>
                        <th>Performed By</th>
                        <th>Event</th>
                        <th>Description</th>
                        <th>IP Address</th>
                        <th>Action</th>
                    </tr>
                </thead>

                <tbody>

                    @forelse($logs as $log)

                        @php
                            $performedBy = $log->user?->name ?? 'Deleted / Unknown User';
                        @endphp

                        <tr>

                            <td>{{ $log->id }}</td>

                            <td>
                                {{ $log->created_at?->format('d M Y, h:i A') ?? '—' }}
                            </td>

                            <td title="{{ $performedBy }}">
                                {{ \Illuminate\Support\Str::limit($performedBy, 25) }}
                            </td>

                            <td title="{{ $log->event }}">
                                {{ \Illuminate\Support\Str::limit($log->event, 25) }}
                            </td>

                            <td title="{{ $log->description }}">
                                {{ \Illuminate\Support\Str::limit($log->description ?? '—', 40) }}
                            </td>

                            <td>{{ $log->ip_address ?? 'N/A' }}</td>

                            <td>
                                <a href="{{ route('audit-logs.show', $log) }}">
                                    View Details
                                </a>
                            </td>

                        </tr>

                    @empty

                        <tr>
                            <td colspan="7" class="empty-table">
                                No audit records found.
                            </td>
                        </tr>

                    @endforelse

                </tbody>

            </table>

        </div>

        @if($logs->hasPages())
            <div style="margin-top:14px;" id="PaginationLinks">
                {{ $logs->links() }}
                <script>
    document.querySelectorAll('#PaginationLinks a, #PaginationLinks span').forEach(function (link) {
        link.classList.add('btn');
    });
</script>
            </div>
        @endif

    </div>
</section>

@endsection
