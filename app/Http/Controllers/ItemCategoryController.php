<?php

namespace App\Http\Controllers;

use App\Models\ItemCategory;
use App\Services\AuditLogger;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

class ItemCategoryController extends Controller
{
    public function index(Request $request): View
    {
        $categories = ItemCategory::with(
            'children.children.children.children.children.children'
        )
            ->whereNull('parent_id')
            ->orderBy('name')
            ->get();

        return view('inventory.categories.index', compact('categories'));
    }

    public function create(): View
    {
        $parentCategories = ItemCategory::where('is_active', true)
            ->orderBy('name')
            ->get();

        return view('inventory.categories.create', compact(
            'parentCategories'
        ));
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'parent_id' => [
                'nullable',
                'integer',
                Rule::exists('item_categories', 'id')
                    ->where('is_active', true)
                    ->whereNull('deleted_at'),
            ],
            'code' => [
                'required',
                'string',
                'max:50',
                'unique:item_categories,code',
            ],
            'name' => ['required', 'string', 'max:255'],
            'description' => ['nullable', 'string', 'max:2000'],
        ]);

        $validated['code'] = strtoupper(trim($validated['code']));
        $validated['is_active'] = true;

        $category = ItemCategory::create($validated);

        app(AuditLogger::class)->log(
            'inventory.category_created',
            'A new inventory category was created.',
            $category,
            null,
            [
                'code' => $category->code,
                'name' => $category->name,
                'parent_id' => $category->parent_id,
                'description' => $category->description,
            ]
        );

        return redirect()
            ->route('inventory.categories.index')
            ->with('success', 'Category created successfully.');
    }

    public function edit(ItemCategory $category): View
    {
        $excludedIds = array_merge(
            [$category->id],
            $this->getDescendantIds($category)
        );

        $parentCategories = ItemCategory::where('is_active', true)
            ->whereNotIn('id', $excludedIds)
            ->orderBy('name')
            ->get();

        return view('inventory.categories.edit', compact(
            'category',
            'parentCategories'
        ));
    }

    public function update(
        Request $request,
        ItemCategory $category
    ): RedirectResponse {

        $validated = $request->validate([
            'parent_id' => [
                'nullable',
                'integer',
                Rule::exists('item_categories', 'id')
                    ->where('is_active', true)
                    ->whereNull('deleted_at'),
            ],
            'code' => [
                'required',
                'string',
                'max:50',
                Rule::unique('item_categories', 'code')
                    ->ignore($category->id),
            ],
            'name' => ['required', 'string', 'max:255'],
            'description' => ['nullable', 'string', 'max:2000'],
        ]);

        $newParentId = $validated['parent_id'] ?? null;

        $excludedIds = array_merge(
            [$category->id],
            $this->getDescendantIds($category)
        );

        if ($newParentId && in_array((int) $newParentId, $excludedIds)) {
            return back()
                ->withErrors([
                    'parent_id' => 'A category cannot be its own parent or a descendant of itself.',
                ])
                ->withInput();
        }

        $validated['code'] = strtoupper(trim($validated['code']));

        $oldValues = [
            'code' => $category->code,
            'name' => $category->name,
            'parent_id' => $category->parent_id,
            'description' => $category->description,
        ];

        $category->update($validated);

        app(AuditLogger::class)->log(
            'inventory.category_updated',
            'Inventory category information was updated.',
            $category,
            $oldValues,
            [
                'code' => $category->code,
                'name' => $category->name,
                'parent_id' => $category->parent_id,
                'description' => $category->description,
            ]
        );

        return redirect()
            ->route('inventory.categories.index')
            ->with('success', 'Category updated successfully.');
    }

    public function toggleStatus(ItemCategory $category): RedirectResponse
    {
        if ($category->is_active) {
            if ($category->activeChildren()->exists()) {
                return back()->with(
                    'error',
                    'Deactivate its active subcategories before deactivating this category.'
                );
            }

            if ($category->items()->where('is_active', true)->exists()) {
                return back()->with(
                    'error',
                    'This category has active inventory items and cannot be deactivated.'
                );
            }
        }

        $oldStatus = $category->is_active;

        $category->update([
            'is_active' => !$oldStatus,
        ]);

        $event = $category->is_active
            ? 'inventory.category_activated'
            : 'inventory.category_deactivated';

        $description = $category->is_active
            ? 'Inventory category was activated.'
            : 'Inventory category was deactivated.';

        app(AuditLogger::class)->log(
            $event,
            $description,
            $category,
            ['is_active' => $oldStatus],
            ['is_active' => $category->is_active]
        );

        return redirect()
            ->route('inventory.categories.index')
            ->with('success', $description);
    }

    private function getDescendantIds(ItemCategory $category): array
    {
        $ids = [];
        $pending = [$category->id];

        while (!empty($pending)) {
            $parentId = array_pop($pending);

            $children = ItemCategory::where('parent_id', $parentId)
                ->pluck('id')
                ->all();

            foreach ($children as $childId) {
                $ids[] = $childId;
                $pending[] = $childId;
            }
        }

        return $ids;
    }
}