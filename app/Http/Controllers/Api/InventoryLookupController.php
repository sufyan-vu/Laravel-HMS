<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\InventoryItem;
use Illuminate\Http\Request;

class InventoryLookupController extends Controller
{
    public function items(Request $request)
    {
        $query = InventoryItem::query()
            ->where('is_active', true)
            ->where('tracking_method', 'individual')
            ->whereNull('deleted_at');

        if ($request->filled('search')) {
            $search = trim($request->search);

            $query->where(function ($q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
                    ->orWhere('code', 'like', "%{$search}%");
            });
        }

        $items = $query
            ->select('id', 'name', 'code', 'category_id')
            ->orderBy('name')
            ->limit(50)
            ->get();

        return response()->json([
            'data' => $items,
        ]);
    }
}