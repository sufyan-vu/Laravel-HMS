<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;
use Carbon\Carbon;
use App\Models\MaintenanceRequest;



class MaintenanceAnalyticsController extends Controller
{
    public function index(Request $request): View
    {
        $validated = $request->validate([
            'from' => ['nullable', 'date'],
            'to' => ['nullable', 'date', 'after_or_equal:from'],
        ]);

        $from = isset($validated['from'])
            ? Carbon::parse($validated['from'])->startOfDay()
            : now()->subMonths(11)->startOfMonth();

        $to = isset($validated['to'])
            ? Carbon::parse($validated['to'])->endOfDay()
            : now()->endOfDay();

        /*
        |--------------------------------------------------------------------------
        | Base maintenance query
        |--------------------------------------------------------------------------
        */

        $baseQuery = DB::table('maintenance_requests')
            ->whereBetween('submitted_at', [$from, $to]);

        $totalComplaints = (clone $baseQuery)->count();

        $completedComplaints = (clone $baseQuery)
            ->whereIn('status', ['verified', 'closed'])
            ->count();

        $openComplaints = (clone $baseQuery)
            ->whereNotIn('status', ['verified', 'closed', 'cancelled', 'rejected'])
            ->count();

        $pendingVerification = (clone $baseQuery)
            ->where('status', 'awaiting_verification')
            ->count();

        /*
        |--------------------------------------------------------------------------
        | Repeatedly faulty individual assets
        |--------------------------------------------------------------------------
        */

        $repeatedAssets = DB::table('maintenance_requests as mr')
            ->join('individual_assets as ia', 'ia.id', '=', 'mr.individual_asset_id')
            ->join('inventory_items as ii', 'ii.id', '=', 'ia.inventory_item_id')
            ->whereNull('ia.deleted_at')
            ->whereNull('ii.deleted_at')
            ->whereBetween('mr.submitted_at', [$from, $to])
            ->select(
                'ia.id',
                'ia.barcode',
                'ia.serial_number',
                'ii.name as item_name',
                DB::raw('COUNT(mr.id) as complaint_count'),
                DB::raw("SUM(CASE WHEN mr.status IN ('verified', 'closed') THEN 1 ELSE 0 END) as repaired_count")
            )
            ->groupBy(
                'ia.id',
                'ia.barcode',
                'ia.serial_number',
                'ii.name'
            )
            ->havingRaw('COUNT(mr.id) > 1')
            ->orderByDesc('complaint_count')
            ->limit(10)
            ->get();

        $repeatedAssetCount = $repeatedAssets->count();

        /*
        |--------------------------------------------------------------------------
        | Most frequently faulty item categories
        |--------------------------------------------------------------------------
        */

        $faultyCategories = DB::table('maintenance_requests as mr')
            ->join('individual_assets as ia', 'ia.id', '=', 'mr.individual_asset_id')
            ->join('inventory_items as ii', 'ii.id', '=', 'ia.inventory_item_id')
            ->join('item_categories as ic', 'ic.id', '=', 'ii.category_id')
            ->whereNull('ia.deleted_at')
            ->whereNull('ii.deleted_at')
            ->whereNull('ic.deleted_at')
            ->whereBetween('mr.submitted_at', [$from, $to])
            ->select(
                'ic.id',
                'ic.name',
                DB::raw('COUNT(mr.id) as complaint_count'),
                DB::raw("SUM(CASE WHEN mr.status IN ('verified', 'closed') THEN 1 ELSE 0 END) as repaired_count")
            )
            ->groupBy('ic.id', 'ic.name')
            ->orderByDesc('complaint_count')
            ->limit(10)
            ->get();

        /*
        |--------------------------------------------------------------------------
        | Most frequently repaired item categories
        |--------------------------------------------------------------------------
        */

        $repairedCategories = DB::table('maintenance_requests as mr')
            ->join('individual_assets as ia', 'ia.id', '=', 'mr.individual_asset_id')
            ->join('inventory_items as ii', 'ii.id', '=', 'ia.inventory_item_id')
            ->join('item_categories as ic', 'ic.id', '=', 'ii.category_id')
            ->whereNull('ia.deleted_at')
            ->whereNull('ii.deleted_at')
            ->whereNull('ic.deleted_at')
            ->whereBetween('mr.submitted_at', [$from, $to])
            ->whereIn('mr.status', ['verified', 'closed'])
            ->select(
                'ic.id',
                'ic.name',
                DB::raw('COUNT(mr.id) as repaired_count')
            )
            ->groupBy('ic.id', 'ic.name')
            ->orderByDesc('repaired_count')
            ->limit(10)
            ->get();

        /*
        |--------------------------------------------------------------------------
        | Monthly complaint and repair trend
        |--------------------------------------------------------------------------
        */
        $driver = DB::connection()->getDriverName();

$monthExpression = match ($driver) {
    'pgsql' => "TO_CHAR(submitted_at, 'YYYY-MM')",
    'sqlite' => "strftime('%Y-%m', submitted_at)",
    'mysql' => "DATE_FORMAT(submitted_at, '%Y-%m')",
    default => throw new RuntimeException(
        "Unsupported database driver: {$driver}"
    ),
};


        $monthlyData = DB::table('maintenance_requests')
            ->whereBetween('submitted_at', [$from, $to])
            ->selectRaw("
                ($monthExpression) as month,
                COUNT(*) as complaints,
                SUM(
                    CASE
                        WHEN status IN ('verified', 'closed') THEN 1
                        ELSE 0
                    END
                ) as repaired
            ")
            ->groupByRaw("($monthExpression)")
            ->orderBy('month')
            ->get();

        /*
        |--------------------------------------------------------------------------
        | Maintenance status distribution
        |--------------------------------------------------------------------------
        */

        $statusData = DB::table('maintenance_requests')
            ->whereBetween('submitted_at', [$from, $to])
            ->select('status', DB::raw('COUNT(*) as total'))
            ->groupBy('status')
            ->orderByDesc('total')
            ->get();

        /*
        |--------------------------------------------------------------------------
        | Average verification time in hours
        |--------------------------------------------------------------------------
        */
        $averageRepairHours = match ($driver) {
    'pgsql' => MaintenanceRequest::query()
        ->whereBetween('submitted_at', [$from, $to])
        ->whereNotNull('verified_at')
        ->selectRaw("
            AVG(EXTRACT(EPOCH FROM (verified_at - submitted_at)) / 3600)
            as average_hours
        ")
        ->value('average_hours'),

    'sqlite' => MaintenanceRequest::query()
        ->whereBetween('submitted_at', [$from, $to])
        ->whereNotNull('verified_at')
        ->selectRaw("
            AVG((julianday(verified_at) - julianday(submitted_at)) * 24)
            as average_hours
        ")
        ->value('average_hours'),

    'mysql' => MaintenanceRequest::query()
        ->whereBetween('submitted_at', [$from, $to])
        ->whereNotNull('verified_at')
        ->selectRaw("
            AVG(TIMESTAMPDIFF(SECOND, submitted_at, verified_at) / 3600)
            as average_hours
        ")
        ->value('average_hours'),

    default => throw new RuntimeException("Unsupported database driver: {$driver}"),
};

        // $averageRepairHours = DB::table('maintenance_requests')
        //     ->whereBetween('submitted_at', [$from, $to])
        //     ->whereNotNull('verified_at')
        //     ->selectRaw("
        //         AVG(
        //             (julianday(verified_at) - julianday(submitted_at)) * 24
        //         ) as average_hours
        //     ")
        //     ->value('average_hours');

        $averageRepairHours = $averageRepairHours !== null
            ? round((float) $averageRepairHours, 1)
            : null;

        return view('maintenance.analytics', compact(
            'from',
            'to',
            'totalComplaints',
            'completedComplaints',
            'openComplaints',
            'pendingVerification',
            'repeatedAssetCount',
            'repeatedAssets',
            'faultyCategories',
            'repairedCategories',
            'monthlyData',
            'statusData',
            'averageRepairHours'
        ));
    }
}
