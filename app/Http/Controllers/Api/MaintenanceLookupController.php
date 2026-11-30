<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use App\Models\User;

class MaintenanceLookupController extends Controller
{

public function index()
{
    $locationsQuery = DB::table('locations')
        ->select('id', 'name', 'parent_id')
        ->orderBy('name');

    if (Schema::hasColumn('locations', 'deleted_at')) {
        $locationsQuery->whereNull('deleted_at');
    }

    $locations = $locationsQuery->get();

    $departmentsQuery = DB::table('departments')
        ->select('id', 'name')
        ->orderBy('name');

    if (Schema::hasColumn('departments', 'deleted_at')) {
        $departmentsQuery->whereNull('deleted_at');
    }

    $departments = $departmentsQuery->get();

    $directAssignments = DB::table('department_location')
        ->get()
        ->groupBy('location_id')
        ->map(fn ($rows) => $rows->pluck('department_id')
            ->map(fn ($id) => (int) $id)
            ->unique()
            ->values()
            ->all());

    $locationMap = $locations->keyBy('id');
    $effectiveDepartments = [];

    $resolveDepartments = function ($locationId) use (
        &$resolveDepartments,
        &$effectiveDepartments,
        $directAssignments,
        $locationMap
    ) {
        if (isset($effectiveDepartments[$locationId])) {
            return $effectiveDepartments[$locationId];
        }

        $direct = $directAssignments->get($locationId, []);

        if (!empty($direct)) {
            return $effectiveDepartments[$locationId] = $direct;
        }

        $parentId = $locationMap[$locationId]->parent_id ?? null;

        if ($parentId && $locationMap->has($parentId)) {
            return $effectiveDepartments[$locationId] =
                $resolveDepartments($parentId);
        }

        return $effectiveDepartments[$locationId] = [];
    };

    $locations = $locations->map(function ($location) use (
        $resolveDepartments
    ) {
        $location->department_ids = $resolveDepartments($location->id);

        return $location;
    });

    return response()->json([
        'data' => [
            'departments' => $departments,
            'locations' => $locations,
        ],
    ]);
}

public function technicians(Request $request)
{
    $validated = $request->validate([
        'department_id' => ['required', 'integer', 'exists:departments,id'],
    ]);

    $departmentId = (int) $validated['department_id'];

    abort_unless(
        $request->user()->hasPermission('maintenance.assign', $departmentId),
        403,
        'You are not authorized to assign maintenance tasks to this department.'
    );

    $technicians = User::query()
        ->where('is_active', true)
        ->whereHas('activeUserRoles', function ($query) use ($departmentId) {
            $query->where(function ($scope) use ($departmentId) {
                $scope->whereNull('department_id')
                    ->orWhere('department_id', $departmentId);
            })->whereHas('role', function ($roleQuery) {
                $roleQuery
                    ->where('name', 'technician')
                    ->where('is_active', true);
            });
        })
        ->select('id', 'name', 'employee_id')
        ->orderBy('name')
        ->get();

    return response()->json([
        'data' => $technicians,
    ]);
}


    public function assets(Request $request)
    {
        $validated = $request->validate([
            'search' => ['required', 'string', 'min:2', 'max:100'],
        ]);

        $search = $validated['search'];

        $query = DB::table('individual_assets')
            ->join(
                'inventory_items',
                'individual_assets.inventory_item_id',
                '=',
                'inventory_items.id'
            )
            ->select(
                'individual_assets.id',
                'individual_assets.barcode',
                'individual_assets.serial_number',
                'individual_assets.location_id',
                'individual_assets.department_id',
                'individual_assets.condition',
                'individual_assets.status',
                'inventory_items.name as item_name'
            )
            ->where(function ($builder) use ($search) {
                $builder->where('individual_assets.barcode', 'like', "%{$search}%")
                    ->orWhere('individual_assets.serial_number', 'like', "%{$search}%")
                    ->orWhere('inventory_items.name', 'like', "%{$search}%");
            })
            ->orderBy('inventory_items.name')
            ->limit(20);

        if (Schema::hasColumn('individual_assets', 'deleted_at')) {
            $query->whereNull('individual_assets.deleted_at');
        }

        return response()->json([
            'data' => $query->get(),
        ]);
    }
}
