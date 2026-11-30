<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Carbon\Carbon;

class MaintenanceAnalyticsController extends Controller
{
    /**
     * Summary analytics.
     */
    public function summary(Request $request)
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

        $baseQuery = DB::table('maintenance_requests')
            ->whereBetween('submitted_at', [$from, $to]);

        $total = (clone $baseQuery)->count();

        $completed = (clone $baseQuery)
            ->whereIn('status', ['verified', 'closed'])
            ->count();

        $open = (clone $baseQuery)
            ->whereNotIn('status', [
                'verified',
                'closed',
                'cancelled',
                'rejected',
            ])
            ->count();

        $pendingVerification = (clone $baseQuery)
            ->where('status', 'awaiting_verification')
            ->count();

        $statusData = (clone $baseQuery)
            ->select('status', DB::raw('COUNT(*) as total'))
            ->groupBy('status')
            ->orderByDesc('total')
            ->get();

        // PostgreSQL-compatible repair time calculation.
        $averageRepairHours = (clone $baseQuery)
            ->whereNotNull('verified_at')
            ->whereNotNull('submitted_at')
            ->selectRaw("
                AVG(
                    EXTRACT(
                        EPOCH FROM (verified_at - submitted_at)
                    ) / 3600.0
                ) as average_hours
            ")
            ->value('average_hours');

        return response()->json([
            'message' => 'Maintenance analytics retrieved successfully.',

            'data' => [
                'period' => [
                    'from' => $from->toDateString(),
                    'to' => $to->toDateString(),
                ],

                'summary' => [
                    'total_complaints' => $total,
                    'completed_complaints' => $completed,
                    'open_complaints' => $open,
                    'pending_verification' => $pendingVerification,

                    'average_repair_hours' => $averageRepairHours !== null
                        ? round((float) $averageRepairHours, 1)
                        : null,
                ],

                'statuses' => $statusData,
            ],
        ]);
    }


    /**
     * Asset, category and monthly breakdown analytics.
     */
    public function breakdowns(Request $request)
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
        | Repeatedly faulty assets
        |--------------------------------------------------------------------------
        */

        $repeatedAssetsQuery = DB::table('maintenance_requests as mr')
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
                DB::raw("
                    SUM(
                        CASE
                            WHEN mr.status IN ('verified', 'closed')
                            THEN 1
                            ELSE 0
                        END
                    ) as repaired_count
                ")
            )
            ->groupBy(
                'ia.id',
                'ia.barcode',
                'ia.serial_number',
                'ii.name'
            )
            ->havingRaw('COUNT(mr.id) > 1');

        $repeatedAssetCount = DB::query()
            ->fromSub(clone $repeatedAssetsQuery, 'repeated_assets')
            ->count();

        $repeatedAssets = (clone $repeatedAssetsQuery)
            ->orderByDesc('complaint_count')
            ->limit(10)
            ->get();


        /*
        |--------------------------------------------------------------------------
        | Item category analytics
        |--------------------------------------------------------------------------
        */

        $categoryData = DB::table('maintenance_requests as mr')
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
                DB::raw("
                    SUM(
                        CASE
                            WHEN mr.status IN ('verified', 'closed')
                            THEN 1
                            ELSE 0
                        END
                    ) as repaired_count
                ")
            )
            ->groupBy('ic.id', 'ic.name')
            ->orderByDesc('complaint_count')
            ->get();

        $faultyCategories = $categoryData
            ->take(10)
            ->values();

        $repairedCategories = $categoryData
            ->sortByDesc('repaired_count')
            ->take(10)
            ->values();


        /*
        |--------------------------------------------------------------------------
        | Monthly complaint and repair trends
        |--------------------------------------------------------------------------
        */

        // PostgreSQL uses TO_CHAR instead of SQLite strftime.
        $monthlyData = DB::table('maintenance_requests')
            ->whereBetween('submitted_at', [$from, $to])
            ->selectRaw("
                TO_CHAR(submitted_at, 'YYYY-MM') as month,
                COUNT(*) as complaints,
                SUM(
                    CASE
                        WHEN status IN ('verified', 'closed')
                        THEN 1
                        ELSE 0
                    END
                ) as repaired
            ")
            ->groupByRaw("TO_CHAR(submitted_at, 'YYYY-MM')")
            ->orderBy('month')
            ->get();

        return response()->json([
            'message' => 'Maintenance breakdowns retrieved successfully.',

            'data' => [
                'period' => [
                    'from' => $from->toDateString(),
                    'to' => $to->toDateString(),
                ],

                'repeated_assets' => [
                    'total' => $repeatedAssetCount,
                    'items' => $repeatedAssets,
                ],

                'faulty_categories' => $faultyCategories,
                'repaired_categories' => $repairedCategories,
                'monthly_trends' => $monthlyData,
            ],
        ]);
    }


    /**
     * Department analytics.
     */
    public function departments(Request $request)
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

        $currentTime = now()->toDateTimeString();

        $departments = DB::table('maintenance_requests as mr')
            ->join('departments as d', 'd.id', '=', 'mr.department_id')
            ->whereBetween('mr.submitted_at', [$from, $to])

            ->select(
                'd.id',
                'd.name'
            )

            ->selectRaw('COUNT(mr.id) as total_complaints')

            ->selectRaw("
                SUM(
                    CASE
                        WHEN mr.status IN ('verified', 'closed')
                        THEN 1
                        ELSE 0
                    END
                ) as completed_complaints
            ")

            ->selectRaw("
                SUM(
                    CASE
                        WHEN mr.status NOT IN (
                            'verified',
                            'closed',
                            'cancelled',
                            'rejected'
                        )
                        THEN 1
                        ELSE 0
                    END
                ) as open_complaints
            ")

            ->selectRaw("
                SUM(
                    CASE
                        WHEN mr.status = 'awaiting_verification'
                        THEN 1
                        ELSE 0
                    END
                ) as pending_verification
            ")

            ->selectRaw("
                SUM(
                    CASE
                        WHEN mr.status NOT IN (
                            'verified',
                            'closed',
                            'cancelled',
                            'rejected'
                        )
                        AND EXISTS (
                            SELECT 1
                            FROM maintenance_assignments ma
                            WHERE ma.maintenance_request_id = mr.id
                            AND ma.released_at IS NULL
                            AND ma.deadline_at IS NOT NULL
                            AND ma.deadline_at < ?
                        )
                        THEN 1
                        ELSE 0
                    END
                ) as overdue_complaints
            ", [$currentTime])

            // PostgreSQL-compatible average repair time.
            ->selectRaw("
                AVG(
                    CASE
                        WHEN mr.verified_at IS NOT NULL
                             AND mr.submitted_at IS NOT NULL
                        THEN EXTRACT(
                            EPOCH FROM (
                                mr.verified_at - mr.submitted_at
                            )
                        ) / 3600.0
                        ELSE NULL
                    END
                ) as average_repair_hours
            ")

            ->groupBy('d.id', 'd.name')
            ->orderByDesc('total_complaints')
            ->get();

        $departments = $departments->map(function ($department) {
            $department->average_repair_hours =
                $department->average_repair_hours !== null
                    ? round(
                        (float) $department->average_repair_hours,
                        1
                    )
                    : null;

            return $department;
        });

        return response()->json([
            'message' => 'Department analytics retrieved successfully.',

            'data' => [
                'period' => [
                    'from' => $from->toDateString(),
                    'to' => $to->toDateString(),
                ],

                'departments' => $departments,
            ],
        ]);
    }


    /**
     * Maintenance team and technician performance.
     */
    public function performance(Request $request)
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

        $currentTime = now()->toDateTimeString();


        /*
        |--------------------------------------------------------------------------
        | First successful verification for each assignment
        |--------------------------------------------------------------------------
        */

        $verifiedAssignments = DB::table('maintenance_updates')
            ->where('event_type', 'verification_approved')
            ->whereNotNull('maintenance_assignment_id')
            ->select('maintenance_assignment_id')
            ->selectRaw('MIN(created_at) as verified_at')
            ->groupBy('maintenance_assignment_id');


        /*
        |--------------------------------------------------------------------------
        | Common performance query
        |--------------------------------------------------------------------------
        */

        $buildPerformanceQuery = function () use (
            $from,
            $to,
            $currentTime,
            $verifiedAssignments
        ) {
            return DB::table('maintenance_assignments as ma')

                ->join(
                    'maintenance_requests as mr',
                    'mr.id',
                    '=',
                    'ma.maintenance_request_id'
                )

                ->leftJoin(
                    'departments as d',
                    'd.id',
                    '=',
                    'ma.department_id'
                )

                ->leftJoinSub(
                    clone $verifiedAssignments,
                    'va',
                    function ($join) {
                        $join->on(
                            'va.maintenance_assignment_id',
                            '=',
                            'ma.id'
                        );
                    }
                )

                ->whereBetween('ma.assigned_at', [$from, $to]);
        };


        /*
        |--------------------------------------------------------------------------
        | Maintenance team performance
        |--------------------------------------------------------------------------
        */

        $teams = $buildPerformanceQuery()

            ->select(
                'ma.department_id',
                DB::raw("COALESCE(d.name, 'Unspecified team') as team_name")
            )

            ->selectRaw('COUNT(ma.id) as assigned_tasks')

            ->selectRaw("
                SUM(
                    CASE
                        WHEN va.verified_at IS NOT NULL
                        THEN 1
                        ELSE 0
                    END
                ) as completed_tasks
            ")

            ->selectRaw("
                SUM(
                    CASE
                        WHEN ma.released_at IS NULL
                        AND mr.status NOT IN (
                            'verified',
                            'closed',
                            'cancelled',
                            'rejected'
                        )
                        THEN 1
                        ELSE 0
                    END
                ) as active_tasks
            ")

            ->selectRaw("
                SUM(
                    CASE
                        WHEN ma.released_at IS NULL
                        AND ma.deadline_at IS NOT NULL
                        AND ma.deadline_at < ?
                        AND mr.status NOT IN (
                            'verified',
                            'closed',
                            'cancelled',
                            'rejected'
                        )
                        THEN 1
                        ELSE 0
                    END
                ) as overdue_tasks
            ", [$currentTime])

            // PostgreSQL-compatible assignment repair time.
            ->selectRaw("
                AVG(
                    CASE
                        WHEN va.verified_at IS NOT NULL
                        THEN EXTRACT(
                            EPOCH FROM (
                                va.verified_at - ma.assigned_at
                            )
                        ) / 3600.0
                        ELSE NULL
                    END
                ) as average_repair_hours
            ")

            ->groupBy('ma.department_id', 'd.name')
            ->orderByDesc('assigned_tasks')
            ->get();


        /*
        |--------------------------------------------------------------------------
        | Technician performance
        |--------------------------------------------------------------------------
        */

        $technicians = $buildPerformanceQuery()

            ->join('users as u', 'u.id', '=', 'ma.assigned_to')

            ->select(
                'ma.assigned_to as technician_id',
                'u.name as technician_name'
            )

            ->selectRaw('COUNT(ma.id) as assigned_tasks')

            ->selectRaw("
                SUM(
                    CASE
                        WHEN va.verified_at IS NOT NULL
                        THEN 1
                        ELSE 0
                    END
                ) as completed_tasks
            ")

            ->selectRaw("
                SUM(
                    CASE
                        WHEN ma.released_at IS NULL
                        AND mr.status NOT IN (
                            'verified',
                            'closed',
                            'cancelled',
                            'rejected'
                        )
                        THEN 1
                        ELSE 0
                    END
                ) as active_tasks
            ")

            ->selectRaw("
                SUM(
                    CASE
                        WHEN ma.released_at IS NULL
                        AND ma.deadline_at IS NOT NULL
                        AND ma.deadline_at < ?
                        AND mr.status NOT IN (
                            'verified',
                            'closed',
                            'cancelled',
                            'rejected'
                        )
                        THEN 1
                        ELSE 0
                    END
                ) as overdue_tasks
            ", [$currentTime])

            // PostgreSQL-compatible assignment repair time.
            ->selectRaw("
                AVG(
                    CASE
                        WHEN va.verified_at IS NOT NULL
                        THEN EXTRACT(
                            EPOCH FROM (
                                va.verified_at - ma.assigned_at
                            )
                        ) / 3600.0
                        ELSE NULL
                    END
                ) as average_repair_hours
            ")

            ->groupBy('ma.assigned_to', 'u.name')
            ->orderByDesc('assigned_tasks')
            ->get();


        /*
        |--------------------------------------------------------------------------
        | Format average repair times
        |--------------------------------------------------------------------------
        */

        $formatResults = function ($items) {
            return $items->map(function ($item) {
                $item->average_repair_hours =
                    $item->average_repair_hours !== null
                        ? round(
                            (float) $item->average_repair_hours,
                            1
                        )
                        : null;

                return $item;
            });
        };


        return response()->json([
            'message' => 'Maintenance performance analytics retrieved successfully.',

            'data' => [
                'period' => [
                    'from' => $from->toDateString(),
                    'to' => $to->toDateString(),
                ],

                'teams' => $formatResults($teams),
                'technicians' => $formatResults($technicians),
            ],
        ]);
    }
}
