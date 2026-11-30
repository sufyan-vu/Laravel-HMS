<?php

namespace App\Http\Controllers;

use App\Models\AssetMovement;
use App\Models\Department;
use App\Models\IndividualAsset;
use App\Models\Location;
use App\Services\AuditLogger;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class AssetMovementController extends Controller
{
    public function create(IndividualAsset $asset)
    {
        $asset->load(['inventoryItem', 'location', 'department']);

        $locations = Location::where('is_active', true)
            ->orderBy('name')
            ->get();

        $departments = Department::where('is_active', true)
            ->orderBy('name')
            ->get();

        return view('inventory.assets.move', compact(
            'asset',
            'locations',
            'departments'
        ));
    }

    public function store(
        Request $request,
        IndividualAsset $asset,
        AuditLogger $auditLogger
    ) {
        $validated = $request->validate([
            'location_id' => ['nullable', 'integer', 'exists:locations,id'],
            'department_id' => ['nullable', 'integer', 'exists:departments,id'],
            'reason' => ['required', 'string', 'max:100'],
            'notes' => ['nullable', 'string', 'max:5000'],
        ]);

        // A destination must include at least a location or department.
        if (empty($validated['location_id']) && empty($validated['department_id'])) {
            throw ValidationException::withMessages([
                'location_id' => 'Select a destination location or department.',
            ]);
        }

        // Only active, non-deleted destinations may be selected.
        if (!empty($validated['location_id'])) {
            $validLocation = Location::whereKey($validated['location_id'])
                ->where('is_active', true)
                ->exists();

            if (!$validLocation) {
                throw ValidationException::withMessages([
                    'location_id' => 'The selected location is inactive or unavailable.',
                ]);
            }
        }

        if (!empty($validated['department_id'])) {
            $validDepartment = Department::whereKey($validated['department_id'])
                ->where('is_active', true)
                ->exists();

            if (!$validDepartment) {
                throw ValidationException::withMessages([
                    'department_id' => 'The selected department is inactive or unavailable.',
                ]);
            }
        }

        DB::transaction(function () use ($asset, $validated, $auditLogger) {
            // Lock the asset to prevent simultaneous transfers.
            $asset = IndividualAsset::whereKey($asset->id)
                ->lockForUpdate()
                ->firstOrFail();

            $oldValues = [
                'location_id' => $asset->location_id,
                'department_id' => $asset->department_id,
            ];

            $newLocationId = $validated['location_id'] ?? null;
            $newDepartmentId = $validated['department_id'] ?? null;

            if (
                (int) $oldValues['location_id'] === (int) $newLocationId
                && (int) $oldValues['department_id'] === (int) $newDepartmentId
            ) {
                throw ValidationException::withMessages([
                    'location_id' => 'The asset is already assigned to this location and department.',
                ]);
            }

            // Record the movement before updating the current assignment.
            AssetMovement::create([
                'individual_asset_id' => $asset->id,
                'movement_type' => 'transfer',

                'from_location_id' => $oldValues['location_id'],
                'from_department_id' => $oldValues['department_id'],

                'to_location_id' => $newLocationId,
                'to_department_id' => $newDepartmentId,

                'moved_by' => auth()->id(),
                'moved_at' => now(),

                'reason' => $validated['reason'],
                'notes' => $validated['notes'] ?? null,
            ]);

            // Update the asset's current assignment.
            $asset->update([
                'location_id' => $newLocationId,
                'department_id' => $newDepartmentId,
            ]);

            $auditLogger->log(
                'inventory.asset_transferred',
                'Asset ' . $asset->barcode . ' was transferred.',
                $asset,
                $oldValues,
                [
                    'location_id' => $newLocationId,
                    'department_id' => $newDepartmentId,
                    'reason' => $validated['reason'],
                ]
            );
        });

        return redirect()
            ->route('inventory.assets.show', $asset)
            ->with('success', 'Asset transferred successfully. Movement history has been updated.');
    }
}
