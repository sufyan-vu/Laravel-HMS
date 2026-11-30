<?php

namespace App\Http\Controllers;

use App\Models\Department;
use App\Services\AuditLogger;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;
use App\Models\Location;
use Illuminate\Support\Facades\DB;

class DepartmentController extends Controller
{
    public function index(Request $request): View
    {
        $departments = Department::query()
            ->when($request->filled('search'), function ($query) use ($request) {
                $search = $request->search;

                $query->where(function ($subQuery) use ($search) {
                    $subQuery
                        ->where('name', 'like', "%{$search}%")
                        ->orWhere('code', 'like', "%{$search}%");
                });
            })
            ->when($request->filled('status'), function ($query) use ($request) {
                $query->where('is_active', $request->status === 'active');
            })
            ->orderBy('name')
            ->paginate(15)
            ->withQueryString();

        return view('departments.index', compact('departments'));
    }

    public function create(): View
    {
        return view('departments.create');
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'code' => ['required', 'string', 'max:50', 'unique:departments,code'],
            'name' => ['required', 'string', 'max:255'],
            'description' => ['nullable', 'string', 'max:2000'],
        ]);

        $validated['code'] = strtoupper(trim($validated['code']));
        $validated['is_active'] = true;

        $department = Department::create($validated);

        app(AuditLogger::class)->log(
            'department.created',
            'A new department was created.',
            $department,
            null,
            [
                'code' => $department->code,
                'name' => $department->name,
                'description' => $department->description,
                'is_active' => $department->is_active,
            ]
        );

        return redirect()
            ->route('departments.index')
            ->with('success', 'Department created successfully.');
    }

    public function edit(Department $department): View
    {
        return view('departments.edit', compact('department'));
    }

    public function update(
        Request $request,
        Department $department
    ): RedirectResponse {

        $validated = $request->validate([
            'code' => [
                'required',
                'string',
                'max:50',
                Rule::unique('departments', 'code')->ignore($department->id),
            ],
            'name' => ['required', 'string', 'max:255'],
            'description' => ['nullable', 'string', 'max:2000'],
        ]);

        $validated['code'] = strtoupper(trim($validated['code']));

        $oldValues = [
            'code' => $department->code,
            'name' => $department->name,
            'description' => $department->description,
        ];

        $department->update($validated);

        app(AuditLogger::class)->log(
            'department.updated',
            'Department information was updated.',
            $department,
            $oldValues,
            [
                'code' => $department->code,
                'name' => $department->name,
                'description' => $department->description,
            ]
        );

        return redirect()
            ->route('departments.index')
            ->with('success', 'Department updated successfully.');
    }

    public function toggleStatus(Department $department): RedirectResponse
    {
        $oldStatus = $department->is_active;

        $department->update([
            'is_active' => !$department->is_active,
        ]);

        $event = $department->is_active
            ? 'department.activated'
            : 'department.deactivated';

        $description = $department->is_active
            ? 'Department was activated.'
            : 'Department was deactivated.';

        app(AuditLogger::class)->log(
            $event,
            $description,
            $department,
            ['is_active' => $oldStatus],
            ['is_active' => $department->is_active]
        );

        return redirect()
            ->route('departments.index')
            ->with('success', $description);
    }

    public function editLocations(Department $department): View
    {
        $locations = Location::with(
            'activeChildren.activeChildren.activeChildren.activeChildren.activeChildren'
        )
            ->whereNull('parent_id')
            ->where('is_active', true)
            ->orderBy('name')
            ->get();
    
        $selectedLocationIds = $department->locations()
            ->pluck('locations.id')
            ->map(fn ($id) => (int) $id)
            ->all();
    
        return view('departments.locations', compact(
            'department',
            'locations',
            'selectedLocationIds'
        ));
    }
    
    public function updateLocations(
        Request $request,
        Department $department
    ): RedirectResponse {
    
        $validated = $request->validate([
            'locations' => ['sometimes', 'array'],
            'locations.*' => [
                'integer',
                'distinct',
                Rule::exists('locations', 'id')
                    ->where('is_active', true)
                    ->whereNull('deleted_at'),
            ],
        ]);
    
        $newLocationIds = collect($validated['locations'] ?? [])
            ->map(fn ($id) => (int) $id)
            ->unique()
            ->values()
            ->all();
    
        $currentLocationIds = $department->locations()
            ->pluck('locations.id')
            ->map(fn ($id) => (int) $id)
            ->all();
    
        $toAdd = array_values(array_diff(
            $newLocationIds,
            $currentLocationIds
        ));
    
        $toRemove = array_values(array_diff(
            $currentLocationIds,
            $newLocationIds
        ));
    
        if (!empty($toAdd) || !empty($toRemove)) {
            DB::transaction(function () use (
                $department,
                $toAdd,
                $toRemove
            ) {
                if (!empty($toRemove)) {
                    $department->locations()->detach($toRemove);
                }
    
                foreach ($toAdd as $locationId) {
                    $department->locations()->attach($locationId, [
                        'assigned_by' => auth()->id(),
                        'assigned_at' => now(),
                    ]);
                }
            });
    
            $oldLocationNames = Location::withTrashed()
                ->whereIn('id', $currentLocationIds)
                ->pluck('name')
                ->all();
    
            $newLocationNames = Location::whereIn('id', $newLocationIds)
                ->pluck('name')
                ->all();
    
            app(AuditLogger::class)->log(
                'department.locations_updated',
                'Department location assignments were updated.',
                $department,
                ['locations' => $oldLocationNames],
                ['locations' => $newLocationNames]
            );
        }
    
        return redirect()
            ->route('departments.locations.edit', $department)
            ->with('success', 'Department locations updated successfully.');
    }
}
