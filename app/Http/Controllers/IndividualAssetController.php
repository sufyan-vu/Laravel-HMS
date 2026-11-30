<?php

namespace App\Http\Controllers;

use App\Models\Department;
use App\Models\IndividualAsset;
use App\Models\InventoryItem;
use App\Models\Location;
use App\Services\AuditLogger;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

class IndividualAssetController extends Controller
{
    public function index(Request $request): View
    {
        $query = IndividualAsset::with([
            'inventoryItem',
            'location',
            'department',
        ]);

        if ($request->filled('search')) {
            $search = trim($request->search);

            $query->where(function ($q) use ($search) {
                $q->where('barcode', 'like', "%{$search}%")
                    ->orWhere('serial_number', 'like', "%{$search}%")
                    ->orWhereHas('inventoryItem', function ($itemQuery) use ($search) {
                        $itemQuery->where('name', 'like', "%{$search}%")
                            ->orWhere('code', 'like', "%{$search}%");
                    });
            });
        }

        foreach (['location_id', 'department_id', 'condition', 'status'] as $filter) {
            if ($request->filled($filter)) {
                $query->where($filter, $request->input($filter));
            }
        }

        $assets = $query->orderByDesc('id')
            ->paginate(15)
            ->withQueryString();

        $locations = Location::where('is_active', true)
            ->orderBy('name')
            ->get();

        $departments = Department::where('is_active', true)
            ->orderBy('name')
            ->get();

        return view('inventory.assets.index', compact(
            'assets',
            'locations',
            'departments'
        ));
    }

    public function create(): View
    {
        $items = InventoryItem::where('is_active', true)
            ->where('tracking_method', InventoryItem::TRACKING_INDIVIDUAL)
            ->orderBy('name')
            ->get();

        $locations = Location::where('is_active', true)
            ->orderBy('name')
            ->get();

        $departments = Department::where('is_active', true)
            ->orderBy('name')
            ->get();

        return view('inventory.assets.create', compact(
            'items',
            'locations',
            'departments'
        ));
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $this->validateAsset($request);

        $asset = DB::transaction(function () use ($validated) {
            $asset = IndividualAsset::create([
                ...$validated,
                'registered_by' => auth()->id(),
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
            'A new individual inventory asset was registered.',
            $asset,
            null,
            $this->auditValues($asset)
        );

        return redirect()
            ->route('inventory.assets.show', $asset)
            ->with('success', 'Asset registered successfully.');
    }

      public function show(IndividualAsset $asset)
    {
        $asset->load([
            'inventoryItem.category',
            'location',
            'department',
            'registeredBy',
            'movements.fromLocation',
            'movements.fromDepartment',
            'movements.toLocation',
            'movements.toDepartment',
            'movements.movedBy',
        ]);

        return view('inventory.assets.show', compact('asset'));
    }

    public function edit(IndividualAsset $asset): View
    {
        $items = InventoryItem::where(function ($query) use ($asset) {
            $query->where('is_active', true)
                ->where('tracking_method', InventoryItem::TRACKING_INDIVIDUAL)
                ->orWhere('id', $asset->inventory_item_id);
        })
            ->orderBy('name')
            ->get();

        $locations = Location::where('is_active', true)
            ->orWhere('id', $asset->location_id)
            ->orderBy('name')
            ->get();

        $departments = Department::where('is_active', true)
            ->orWhere('id', $asset->department_id)
            ->orderBy('name')
            ->get();

        return view('inventory.assets.edit', compact(
            'asset',
            'items',
            'locations',
            'departments'
        ));
    }

    public function update(
    Request $request,
    IndividualAsset $asset
): RedirectResponse {

    $validated = $this->validateAsset($request);

    // Prevent ordinary editing from changing asset assignments.
    unset(
        $validated['location_id'],
        $validated['department_id']
    );

    $oldValues = $this->auditValues($asset);

    $asset->update($validated);

    app(AuditLogger::class)->log(
        'inventory.asset_updated',
        'Individual asset information was updated.',
        $asset,
        $oldValues,
        $this->auditValues($asset)
    );

    return redirect()
        ->route('inventory.assets.show', $asset)
        ->with('success', 'Asset information updated successfully.');
}

    private function validateAsset(Request $request): array
    {
        return $request->validate([
            'inventory_item_id' => [
                'required',
                'integer',
                Rule::exists('inventory_items', 'id')
                    ->where('is_active', true)
                    ->where('tracking_method', 'individual')
                    ->whereNull('deleted_at'),
            ],

            'serial_number' => [
                'nullable',
                'string',
                'max:150',
            ],

            'location_id' => [
                'nullable',
                'integer',
                Rule::exists('locations', 'id')
                    ->where('is_active', true)
                    ->whereNull('deleted_at'),
            ],

            'department_id' => [
                'nullable',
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

            'purchase_date' => [
                'nullable',
                'date',
            ],

            'warranty_expiry' => [
                'nullable',
                'date',
                'after_or_equal:purchase_date',
            ],

            'notes' => [
                'nullable',
                'string',
                'max:5000',
            ],
        ]);
    }

    private function auditValues(IndividualAsset $asset): array
    {
        return [
            'inventory_item_id' => $asset->inventory_item_id,
            'barcode' => $asset->barcode,
            'serial_number' => $asset->serial_number,
            'location_id' => $asset->location_id,
            'department_id' => $asset->department_id,
            'condition' => $asset->condition,
            'status' => $asset->status,
            'purchase_date' => $asset->purchase_date?->toDateString(),
            'warranty_expiry' => $asset->warranty_expiry?->toDateString(),
            'notes' => $asset->notes,
        ];
    }
}
