<?php

namespace App\Http\Controllers;

use App\Models\InventoryItem;
use App\Models\ItemCategory;
use App\Services\AuditLogger;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Validation\Rule;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Throwable;
use RuntimeException;

class InventoryItemController extends Controller
{
    public function index(Request $request): View
    {
        $query = InventoryItem::with('category');

        if ($request->filled('search')) {
            $search = trim($request->search);

            $query->where(function ($q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
                    ->orWhere('code', 'like', "%{$search}%")
                    ->orWhere('manufacturer', 'like', "%{$search}%")
                    ->orWhere('model_number', 'like', "%{$search}%");
            });
        }

        if ($request->filled('category_id')) {
            $query->where('category_id', $request->category_id);
        }

        if ($request->filled('item_type')) {
            $query->where('item_type', $request->item_type);
        }

        if ($request->filled('tracking_method')) {
            $query->where('tracking_method', $request->tracking_method);
        }

        if ($request->filled('status')) {
            $query->where('is_active', $request->status === 'active');
        }

        $items = $query->orderBy('name')->paginate(15)->withQueryString();

        $categories = ItemCategory::where('is_active', true)
            ->orderBy('name')
            ->get();

        return view('inventory.items.index', compact('items', 'categories'));
    }

    public function create(): View
    {
        $categories = ItemCategory::where('is_active', true)
            ->orderBy('name')
            ->get();

        return view('inventory.items.create', compact('categories'));
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $this->validateItem($request);

        $uploadedImage = $validated['image'] ?? null;

        unset($validated['image'], $validated['remove_image']);

        $validated['code'] = strtoupper(trim($validated['code']));
        $validated['is_active'] = true;

        $newImagePath = null;

        if ($uploadedImage instanceof UploadedFile) {
            $newImagePath = $this->storeWebpImage($uploadedImage);
            $validated['image_path'] = $newImagePath;
        }

        try {
            $item = InventoryItem::create($validated);
        } catch (Throwable $exception) {
            if ($newImagePath) {
                Storage::disk('public')->delete($newImagePath);
            }

            throw $exception;
        }

        app(AuditLogger::class)->log(
            'inventory.item_created',
            'A new inventory catalogue item was created.',
            $item,
            null,
            $this->auditValues($item)
        );

        return redirect()->route('inventory.items.index')
            ->with('success', 'Catalogue item created successfully.');
    }

    public function edit(InventoryItem $item): View
    {
        $categories = ItemCategory::where('is_active', true)
            ->orWhere('id', $item->category_id)
            ->orderBy('name')
            ->get();

        return view('inventory.items.edit', compact('item', 'categories'));
    }

    public function update(Request $request, InventoryItem $item): RedirectResponse
    {
        $validated = $this->validateItem($request, $item);

        $uploadedImage = $validated['image'] ?? null;
        $removeImage = $request->boolean('remove_image');

        unset($validated['image'], $validated['remove_image']);

        $validated['code'] = strtoupper(trim($validated['code']));

        $oldImagePath = $item->image_path;
        $newImagePath = null;

        if ($uploadedImage instanceof UploadedFile) {
            $newImagePath = $this->storeWebpImage($uploadedImage);
            $validated['image_path'] = $newImagePath;
        } elseif ($removeImage) {
            $validated['image_path'] = null;
        }

        $oldValues = $this->auditValues($item);

        try {
            $item->update($validated);
        } catch (Throwable $exception) {
            if ($newImagePath) {
                Storage::disk('public')->delete($newImagePath);
            }

            throw $exception;
        }

        app(AuditLogger::class)->log(
            'inventory.item_updated',
            'Inventory catalogue item information was updated.',
            $item,
            $oldValues,
            $this->auditValues($item)
        );

        // Delete the previous image only after the database update succeeds.
        if (
            $oldImagePath &&
            $oldImagePath !== $item->image_path
        ) {
            Storage::disk('public')->delete($oldImagePath);
        }

        return redirect()->route('inventory.items.index')
            ->with('success', 'Catalogue item updated successfully.');
    }

    public function toggleStatus(InventoryItem $item): RedirectResponse
    {
        $oldStatus = $item->is_active;

        $item->update(['is_active' => !$oldStatus]);

        $event = $item->is_active
            ? 'inventory.item_activated'
            : 'inventory.item_deactivated';

        $description = $item->is_active
            ? 'Inventory catalogue item was activated.'
            : 'Inventory catalogue item was deactivated.';

        app(AuditLogger::class)->log(
            $event,
            $description,
            $item,
            ['is_active' => $oldStatus],
            ['is_active' => $item->is_active]
        );

        return redirect()->route('inventory.items.index')
            ->with('success', $description);
    }

private function validateItem(
    Request $request,
    ?InventoryItem $item = null
): array {
    $rules = [
        'category_id' => [
            'required',
            'integer',
            Rule::exists('item_categories', 'id')
                ->where('is_active', true)
                ->whereNull('deleted_at'),
        ],

        'code' => [
            'required',
            'string',
            'max:50',
            Rule::unique('inventory_items', 'code')->ignore($item?->id),
        ],

        'name' => ['required', 'string', 'max:255'],
        'description' => ['nullable', 'string', 'max:2000'],

        'item_type' => [
            'required',
            Rule::in([
                InventoryItem::TYPE_CONSUMABLE,
                InventoryItem::TYPE_NON_CONSUMABLE,
            ]),
        ],

        'tracking_method' => [
            'required',
            Rule::in([
                InventoryItem::TRACKING_INDIVIDUAL,
                InventoryItem::TRACKING_BULK,
            ]),
        ],

        'unit_of_measure' => ['required', 'string', 'max:50'],
        'minimum_stock_level' => ['nullable', 'numeric', 'min:0'],
        'manufacturer' => ['nullable', 'string', 'max:255'],
        'model_number' => ['nullable', 'string', 'max:255'],

        'remove_image' => ['nullable', 'boolean'],
    ];

    // Only validate an image when an actual upload is received.
    if ($request->hasFile('image')) {
        $rules['image'] = [
            'image',
            'mimes:jpg,jpeg,png,webp',
            'max:5120',
        ];
    }

    return $request->validate($rules);
}
    /**
     * Resize an uploaded image and save it as WebP.
     * Maximum dimensions: 1200 x 1200 pixels.
     * WebP quality: 80%.
     */
    private function storeWebpImage(UploadedFile $uploadedImage): string
    {
        if (!function_exists('imagewebp')) {
            throw new RuntimeException(
                'PHP GD WebP support is not enabled.'
            );
        }

        $imageData = file_get_contents($uploadedImage->getRealPath());

        if ($imageData === false) {
            throw new RuntimeException('Unable to read the uploaded image.');
        }

        $source = @imagecreatefromstring($imageData);

        if ($source === false) {
            throw new RuntimeException('Unable to process the uploaded image.');
        }

        $canvas = null;

        try {
            $originalWidth = imagesx($source);
            $originalHeight = imagesy($source);

            if ($originalWidth < 1 || $originalHeight < 1) {
                throw new RuntimeException('The uploaded image has invalid dimensions.');
            }

            $scale = min(
                1,
                1200 / $originalWidth,
                1200 / $originalHeight
            );

            $newWidth = max(1, (int) round($originalWidth * $scale));
            $newHeight = max(1, (int) round($originalHeight * $scale));

            $canvas = imagecreatetruecolor($newWidth, $newHeight);

            if ($canvas === false) {
                throw new RuntimeException('Unable to prepare the image for conversion.');
            }

            // Preserve transparency from PNG and WebP images.
            imagealphablending($canvas, false);
            imagesavealpha($canvas, true);

            $transparent = imagecolorallocatealpha($canvas, 0, 0, 0, 127);
            imagefill($canvas, 0, 0, $transparent);

            imagecopyresampled(
                $canvas,
                $source,
                0,
                0,
                0,
                0,
                $newWidth,
                $newHeight,
                $originalWidth,
                $originalHeight
            );

            ob_start();

            $encoded = imagewebp($canvas, null, 80);
            $webpData = ob_get_clean();

            if (!$encoded || $webpData === false || $webpData === '') {
                throw new RuntimeException('Unable to convert the image to WebP.');
            }

            $path = 'inventory/items/' . Str::uuid() . '.webp';

            $saved = Storage::disk('public')->put($path, $webpData);

            if (!$saved) {
                throw new RuntimeException('Unable to save the converted image.');
            }

            return $path;
        } finally {
            imagedestroy($source);

            if ($canvas !== null) {
                imagedestroy($canvas);
            }
        }
    }

    private function auditValues(InventoryItem $item): array
    {
        return [
            'category_id' => $item->category_id,
            'code' => $item->code,
            'name' => $item->name,
            'description' => $item->description,
            'item_type' => $item->item_type,
            'tracking_method' => $item->tracking_method,
            'unit_of_measure' => $item->unit_of_measure,
            'minimum_stock_level' => $item->minimum_stock_level,
            'manufacturer' => $item->manufacturer,
            'model_number' => $item->model_number,
            'image_path' => $item->image_path,
            'is_active' => $item->is_active,
        ];
    }
}