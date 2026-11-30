<?php

namespace App\Http\Controllers;

use App\Models\Location;
use App\Services\AuditLogger;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

class LocationController extends Controller
{
    private const TYPES = [
        'building',
        'floor',
        'ward',
        'room',
        'hall',
        'section',
    ];

    private const CHILD_TYPES = [
        'building' => ['floor', 'ward', 'hall', 'section'],
        'floor' => ['ward', 'room', 'hall', 'section'],
        'ward' => ['room', 'section'],
        'hall' => ['room', 'section'],
        'section' => ['room'],
        'room' => [],
    ];

    public function index(): View
    {
        $locations = Location::with(
            'children.children.children.children.children.children'
        )
            ->whereNull('parent_id')
            ->orderBy('name')
            ->get();

        return view('locations.index', compact('locations'));
    }

    public function create(Request $request): View
    {
        $parents = Location::where('is_active', true)
            ->orderBy('name')
            ->get();

        $selectedParentId = $request->query('parent_id');

        return view('locations.create', compact(
            'parents',
            'selectedParentId'
        ));
    }
    public function store(Request $request): RedirectResponse
    {
        $request->merge([
            'code' => strtoupper(trim((string) $request->code)),
        ]);

        $validated = $request->validate([
            'code' => ['required', 'string', 'max:50', 'unique:locations,code'],
            'name' => ['required', 'string', 'max:255'],
            'type' => ['required', Rule::in(self::TYPES)],
            'parent_id' => [
                'nullable',
                'integer',
                Rule::exists('locations', 'id')->where(function ($query) {
                    $query->where('is_active', true)
                        ->whereNull('deleted_at');
                }),
                function ($attribute, $value, $fail) use ($request) {

                    $type = $request->input('type');

                    if (!$value) {
                        if ($type !== 'building') {
                            $fail('A top-level location must be a Building.');
                        }

                        return;
                    }

                    $parent = Location::find($value);

                    if (!$parent) {
                        return;
                    }

                    $allowedTypes = self::CHILD_TYPES[$parent->type] ?? [];

                    if (!in_array($type, $allowedTypes, true)) {
                        $fail("A {$type} cannot be placed inside a {$parent->type}.");
                    }
                },
            ],
            'description' => ['nullable', 'string', 'max:2000'],
        ]);

        $validated['is_active'] = true;

        $location = Location::create($validated);

        app(AuditLogger::class)->log(
            'location.created',
            'A new location was created.',
            $location,
            null,
            [
                'code' => $location->code,
                'name' => $location->name,
                'type' => $location->type,
                'parent_id' => $location->parent_id,
                'description' => $location->description,
            ]
        );

        return redirect()
            ->route('locations.index')
            ->with('success', 'Location created successfully.');
    }

    public function edit(Location $location): View
    {
        $excludedIds = array_merge(
            [$location->id],
            $this->getDescendantIds($location)
        );

        $parents = Location::where('is_active', true)
            ->whereNotIn('id', $excludedIds)
            ->orderBy('name')
            ->get();

        return view('locations.edit', compact('location', 'parents'));
    }

    public function update(Request $request, Location $location): RedirectResponse
    {
        $request->merge([
            'code' => strtoupper(trim((string) $request->code)),
        ]);

        $validated = $request->validate([
            'code' => [
                'required',
                'string',
                'max:50',
                Rule::unique('locations', 'code')->ignore($location->id),
            ],
            'name' => ['required', 'string', 'max:255'],
            'type' => ['required', Rule::in(self::TYPES)],
            'parent_id' => [
                'nullable',
                'integer',
                Rule::exists('locations', 'id')->where(function ($query) {
                    $query->where('is_active', true)
                        ->whereNull('deleted_at');
                }),
                function ($attribute, $value, $fail) use ($request, $location) {
            
                    if ($value && in_array(
                        (int) $value,
                        array_merge(
                            [$location->id],
                            $this->getDescendantIds($location)
                        ),
                        true
                    )) {
                        $fail('A location cannot be assigned to itself or one of its own descendants.');
                        return;
                    }
            
                    $type = $request->input('type');
            
                    if (!$value) {
                        if ($type !== 'building') {
                            $fail('A top-level location must be a Building.');
                        }
            
                        return;
                    }
            
                    $parent = Location::find($value);
            
                    if (!$parent) {
                        return;
                    }
            
                    $allowedTypes = self::CHILD_TYPES[$parent->type] ?? [];
            
                    if (!in_array($type, $allowedTypes, true)) {
                        $fail("A {$type} cannot be placed inside a {$parent->type}.");
                    }
                },
            ],            'description' => ['nullable', 'string', 'max:2000'],
        ]);

        $oldValues = [
            'code' => $location->code,
            'name' => $location->name,
            'type' => $location->type,
            'parent_id' => $location->parent_id,
            'description' => $location->description,
        ];

        $location->update($validated);

        app(AuditLogger::class)->log(
            'location.updated',
            'Location information was updated.',
            $location,
            $oldValues,
            [
                'code' => $location->code,
                'name' => $location->name,
                'type' => $location->type,
                'parent_id' => $location->parent_id,
                'description' => $location->description,
            ]
        );

        return redirect()
            ->route('locations.index')
            ->with('success', 'Location updated successfully.');
    }

    public function toggleStatus(Location $location): RedirectResponse
    {
        if ($location->is_active && $location->children()->where('is_active', true)->exists()) {
            return redirect()
                ->route('locations.index')
                ->with('error', 'This location has active child locations. Deactivate those first.');
        }

        $oldStatus = $location->is_active;

        $location->update([
            'is_active' => !$oldStatus,
        ]);

        $event = $location->is_active
            ? 'location.activated'
            : 'location.deactivated';

        $description = $location->is_active
            ? 'Location was activated.'
            : 'Location was deactivated.';

        app(AuditLogger::class)->log(
            $event,
            $description,
            $location,
            ['is_active' => $oldStatus],
            ['is_active' => $location->is_active]
        );

        return redirect()
            ->route('locations.index')
            ->with('success', $description);
    }

    private function getDescendantIds(Location $location): array
    {
        $ids = [];
        $pending = [$location->id];

        while (!empty($pending)) {
            $children = Location::whereIn('parent_id', $pending)
                ->pluck('id')
                ->all();

            $newIds = array_diff($children, $ids);

            if (empty($newIds)) {
                break;
            }

            $ids = array_merge($ids, $newIds);
            $pending = $newIds;
        }

        return $ids;
    }
}
