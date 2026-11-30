
@extends('layouts.app')

@section('title', 'Maintenance Analytics')
@section('topbar-title', 'Maintenance Analytics')

@section('content')

<div class="page-content">

    {{-- DATE FILTERS --}}
    <section class="content-section">

        <div class="panel-heading">
            Reporting Period
        </div>

        <div class="panel-body">

            <form method="GET" action="{{ route('maintenance.analytics') }}">

                <table class="data-table account-table">
                    <tbody>

                        <tr>
                            <th>From Date</th>
                            <td style="padding:0;">
                                <input
                                    type="date"
                                    id="from"
                                    name="from"
                                    value="{{ $from->format('Y-m-d') }}"
                                    class="w-100"
                                    required
                                >
                            </td>
                        </tr>

                        <tr>
                            <th>To Date</th>
                            <td style="padding:0;">
                                <input
                                    type="date"
                                    id="to"
                                    name="to"
                                    value="{{ $to->format('Y-m-d') }}"
                                    class="w-100"
                                    required
                                >
                            </td>
                        </tr>

                        <tr>
                            <th></th>
                            <td style="padding:0;">

                                <button type="submit" class="btn btn-primary">
                                    Apply Filter
                                </button>

                                <a
                                    href="{{ route('maintenance.analytics') }}"
                                    class="btn btn-secondary"
                                >
                                    Last 12 Months
                                </a>

                                <a
                                    href="{{ route('maintenance.analytics', [
                                        'from' => now()->subDays(29)->toDateString(),
                                        'to' => now()->toDateString()
                                    ]) }}"
                                    class="btn btn-secondary"
                                >
                                    Last 30 Days
                                </a>

                                <a
                                    href="{{ route('maintenance.analytics', [
                                        'from' => now()->subMonths(3)->toDateString(),
                                        'to' => now()->toDateString()
                                    ]) }}"
                                    class="btn btn-secondary"
                                >
                                    3 Months
                                </a>

                                <a
                                    href="{{ route('maintenance.analytics', [
                                        'from' => now()->subMonths(6)->toDateString(),
                                        'to' => now()->toDateString()
                                    ]) }}"
                                    class="btn btn-secondary"
                                >
                                    6 Months
                                </a>

                            </td>
                        </tr>

                    </tbody>
                </table>

            </form>

            <div style="margin-top:10px; font-size:12px; color:#6c757d;">
                Reporting period:
                <strong>{{ $from->format('d M Y') }}</strong>
                to
                <strong>{{ $to->format('d M Y') }}</strong>
            </div>

        </div>
    </section>


    {{-- SUMMARY --}}
    <section class="content-section">

        <div class="panel-heading">
            Maintenance Summary
        </div>

        <div class="panel-body">

            <table class="table-compact" style="font-size:12px;">

                <tbody>

                    <tr>
                        <th>Total Complaints</th>
                        <td>{{ number_format($totalComplaints) }}</td>

                        <th>Verified / Closed</th>
                        <td>{{ number_format($completedComplaints) }}</td>
                    </tr>

                    <tr>
                        <th>Open Complaints</th>
                        <td>{{ number_format($openComplaints) }}</td>

                        <th>Awaiting Verification</th>
                        <td>{{ number_format($pendingVerification) }}</td>
                    </tr>

                    <tr>
                        <th>Repeatedly Reported Assets</th>
                        <td>{{ number_format($repeatedAssetCount) }}</td>

                        <th>Average Verification Time</th>
                        <td>
                            @if($averageRepairHours !== null)
                                {{ number_format($averageRepairHours, 1) }} hours
                            @else
                                —
                            @endif
                        </td>
                    </tr>

                </tbody>

            </table>

        </div>
    </section>


    {{-- CHARTS --}}
    <section class="content-section">

        <div class="panel-heading">
            Maintenance Performance Charts
        </div>

        <div class="panel-body">

            <div class="table-wrapper">

                <table class="data-table" style="font-size:12px;">

                    <tbody>

                        <tr>
                            <th style="width:50%;">Most Faulty Item Categories</th>
                            <th style="width:50%;">Most Repaired Item Categories</th>
                        </tr>

                        <tr>
                            <td>
                                <div style="height:260px;">
                                    <canvas id="faultyCategoriesChart"></canvas>
                                </div>
                            </td>

                            <td>
                                <div style="height:260px;">
                                    <canvas id="repairedCategoriesChart"></canvas>
                                </div>
                            </td>
                        </tr>

                        <tr>
                            <th>Monthly Complaints and Outcomes</th>
                            <th>Complaint Status Distribution</th>
                        </tr>

                        <tr>
                            <td>
                                <div style="height:260px;">
                                    <canvas id="monthlyChart"></canvas>
                                </div>
                            </td>

                            <td>
                                <div style="height:260px;">
                                    <canvas id="statusChart"></canvas>
                                </div>
                            </td>
                        </tr>

                    </tbody>

                </table>

            </div>

        </div>
    </section>


    {{-- REPEATED ASSETS --}}
    <section class="content-section">

        <div class="panel-heading">
            Repeatedly Reported Individual Assets
        </div>

        <div class="panel-body">

            @if($repeatedAssets->isNotEmpty())

                <div class="table-wrapper">

                    <table class="table-compact" style="font-size:12px;">

                        <thead>
                            <tr>
                                <th>#</th>
                                <th>Item</th>
                                <th>Barcode</th>
                                <th>Serial Number</th>
                                <th>Total Complaints</th>
                                <th>Verified / Closed</th>
                            </tr>
                        </thead>

                        <tbody>

                            @foreach($repeatedAssets as $index => $asset)

                                <tr>
                                    <td>{{ $index + 1 }}</td>
                                    <td title="{{ $asset->item_name }}">
                                        {{ \Illuminate\Support\Str::limit($asset->item_name, 35) }}
                                    </td>
                                    <td>{{ $asset->barcode ?? '—' }}</td>
                                    <td>{{ $asset->serial_number ?? '—' }}</td>
                                    <td>{{ $asset->complaint_count }}</td>
                                    <td>{{ $asset->repaired_count }}</td>
                                </tr>

                            @endforeach

                        </tbody>

                    </table>

                </div>

            @else

                <div class="empty-table">
                    No repeatedly reported individual assets found in this period.
                </div>

            @endif

        </div>
    </section>


    {{-- CATEGORY DETAILS --}}
    <section class="content-section">

        <div class="panel-heading">
            Category Performance
        </div>

        <div class="panel-body">

            <div class="table-wrapper">

                <table class="table-compact" style="font-size:12px;">

                    <thead>
                        <tr>
                            <th>Faulty Category</th>
                            <th>Complaints</th>
                            <th>Verified / Closed</th>
                            <th>Repaired Category</th>
                            <th>Verified / Closed</th>
                        </tr>
                    </thead>

                    <tbody>

                        @php
                            $categoryRows = max(
                                $faultyCategories->count(),
                                $repairedCategories->count()
                            );
                        @endphp

                        @if($categoryRows > 0)

                            @for($i = 0; $i < $categoryRows; $i++)

                                @php
                                    $faulty = $faultyCategories->get($i);
                                    $repaired = $repairedCategories->get($i);
                                @endphp

                                <tr>

                                    <td>
                                        {{ $faulty?->name ?? '—' }}
                                    </td>

                                    <td>
                                        {{ $faulty?->complaint_count ?? '—' }}
                                    </td>

                                    <td>
                                        {{ $faulty?->repaired_count ?? '—' }}
                                    </td>

                                    <td>
                                        {{ $repaired?->name ?? '—' }}
                                    </td>

                                    <td>
                                        {{ $repaired?->repaired_count ?? '—' }}
                                    </td>

                                </tr>

                            @endfor

                        @else

                            <tr>
                                <td colspan="5" class="empty-table">
                                    No category-linked complaints found.
                                </td>
                            </tr>

                        @endif

                    </tbody>

                </table>

            </div>

        </div>
    </section>

</div>


{{-- CHART.JS --}}
<script src="https://cdn.jsdelivr.net/npm/chart.js"></script>

<script>
document.addEventListener('DOMContentLoaded', function () {

    const faultyLabels = @json($faultyCategories->pluck('name')->values());
    const faultyValues = @json($faultyCategories->pluck('complaint_count')->values());

    const repairedLabels = @json($repairedCategories->pluck('name')->values());
    const repairedValues = @json($repairedCategories->pluck('repaired_count')->values());

    const monthlyLabels = @json($monthlyData->pluck('month')->values());
    const monthlyComplaints = @json($monthlyData->pluck('complaints')->values());
    const monthlyRepaired = @json($monthlyData->pluck('repaired')->values());

    const statusLabels = @json($statusData->pluck('status')->values());
    const statusValues = @json($statusData->pluck('total')->values());

    const commonOptions = {
        responsive: true,
        maintainAspectRatio: false,
        plugins: {
            legend: {
                position: 'bottom'
            }
        }
    };

    new Chart(document.getElementById('faultyCategoriesChart'), {
        type: 'bar',
        data: {
            labels: faultyLabels,
            datasets: [{
                label: 'Complaints',
                data: faultyValues,
                backgroundColor: '#547da5'
            }]
        },
        options: {
            ...commonOptions,
            indexAxis: 'y',
            scales: {
                x: {
                    beginAtZero: true,
                    ticks: { precision: 0 }
                }
            }
        }
    });

    new Chart(document.getElementById('repairedCategoriesChart'), {
        type: 'bar',
        data: {
            labels: repairedLabels,
            datasets: [{
                label: 'Verified / Closed',
                data: repairedValues,
                backgroundColor: '#56866c'
            }]
        },
        options: {
            ...commonOptions,
            indexAxis: 'y',
            scales: {
                x: {
                    beginAtZero: true,
                    ticks: { precision: 0 }
                }
            }
        }
    });

    new Chart(document.getElementById('monthlyChart'), {
        type: 'line',
        data: {
            labels: monthlyLabels,
            datasets: [
                {
                    label: 'Complaints',
                    data: monthlyComplaints,
                    borderColor: '#547da5',
                    backgroundColor: '#547da5',
                    tension: 0.25
                },
                {
                    label: 'Verified / Closed',
                    data: monthlyRepaired,
                    borderColor: '#56866c',
                    backgroundColor: '#56866c',
                    tension: 0.25
                }
            ]
        },
        options: {
            ...commonOptions,
            scales: {
                y: {
                    beginAtZero: true,
                    ticks: { precision: 0 }
                }
            }
        }
    });

    new Chart(document.getElementById('statusChart'), {
        type: 'doughnut',
        data: {
            labels: statusLabels.map(function (status) {
                return status.replaceAll('_', ' ').replace(/\b\w/g, function (letter) {
                    return letter.toUpperCase();
                });
            }),
            datasets: [{
                data: statusValues,
                backgroundColor: [
                    '#547da5',
                    '#56866c',
                    '#c49a52',
                    '#8b719f',
                    '#b96c6c',
                    '#6d9294',
                    '#929292'
                ]
            }]
        },
        options: commonOptions
    });

});
</script>

@endsection
