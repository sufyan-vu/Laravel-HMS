<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\IndividualAsset;
use App\Services\AuditLogger;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class IndividualAssetController extends Controller
{
    public function store(Request $request)
    {
        $validated = $request->validate([
            'inventory_item_id' => [
                'required',
                'integer',
                Rule::exists('inventory_items', 'id')
                    ->where('is_active', true)
                    ->where('tracking_method', 'individual')
                    ->whereNull('deleted_at'),
            ],

            'serial_number' => ['nullable', 'string', 'max:150'],

            'location_id' => [
                'required',
                'integer',
                Rule::exists('locations', 'id')
                    ->where('is_active', true)
                    ->whereNull('deleted_at'),
            ],

            'department_id' => [
                'required',
                'integer',
                Rule::exists('departments', 'id')
                    ->where('is_active', true)
                    ->whereNull('deleted_at'),
            ],

            'condition' => [
                'required',
                Rule::in([
                    IndividualAsset::CONDITION_GOOD,
                    IndividualAsset::CONDITION_FAIR,
                    IndividualAsset::CONDITION_DAMAGED,
                    IndividualAsset::CONDITION_NON_FUNCTIONAL,
                ]),
            ],

            'status' => [
                'required',
                Rule::in([
                    IndividualAsset::STATUS_ACTIVE,
                    IndividualAsset::STATUS_IN_REPAIR,
                    IndividualAsset::STATUS_RETIRED,
                    IndividualAsset::STATUS_LOST,
                ]),
            ],

            'purchase_date' => ['nullable', 'date'],
            'warranty_expiry' => [
                'nullable',
                'date',
                'after_or_equal:purchase_date',
            ],
            'notes' => ['nullable', 'string', 'max:5000'],
        ]);

        // Validate department against the selected location
        // or its nearest ancestor with department assignments.
        $currentLocationId = $validated['location_id'];
        $departmentHasLocation = false;

        while ($currentLocationId) {
            $assignments = DB::table('department_location')
                ->where('location_id', $currentLocationId);

            if ((clone $assignments)->exists()) {
                $departmentHasLocation = $assignments
                    ->where('department_id', $validated['department_id'])
                    ->exists();

                break;
            }

            $currentLocationId = DB::table('locations')
                ->where('id', $currentLocationId)
                ->value('parent_id');
        }

        if (!$departmentHasLocation) {
            throw ValidationException::withMessages([
                'department_id' =>
                    'This department is not assigned to the selected location or its parent locations.',
            ]);
        }

        $asset = DB::transaction(function () use ($validated, $request) {
            $asset = IndividualAsset::create([
                ...$validated,
                'registered_by' => $request->user()->id,
                'barcode' => null,
            ]);

            $asset->update([
                'barcode' => 'AST-' . str_pad(
                    (string) $asset->id,
                    6,
                    '0',
                    STR_PAD_LEFT
                ),
            ]);

            return $asset;
        });

        app(AuditLogger::class)->log(
            'inventory.asset_created',
            'A new individual inventory asset was registered through the mobile API.',
            $asset,
            null,
            [
                'inventory_item_id' => $asset->inventory_item_id,
                'barcode' => $asset->barcode,
                'serial_number' => $asset->serial_number,
                'location_id' => $asset->location_id,
                'department_id' => $asset->department_id,
                'condition' => $asset->condition,
                'status' => $asset->status,
            ]
        );

        $asset->load([
            'inventoryItem',
            'location',
            'department',
        ]);

        return response()->json([
            'message' => 'Asset registered successfully.',
            'data' => $asset,
        ], 201);
    }
}
