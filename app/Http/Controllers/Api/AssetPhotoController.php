<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\AssetPhoto;
use App\Models\IndividualAsset;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;

class AssetPhotoController extends Controller
{
    /**
     * Retrieve all photographs belonging to an asset.
     */
    public function index(IndividualAsset $asset)
    {
        $photos = $asset->photos()->get()->map(function ($photo) {
            return [
                'id' => $photo->id,
                'photo_path' => $photo->photo_path,
                'url' => Storage::disk('public')->url($photo->photo_path),
                'caption' => $photo->caption,
                'uploaded_by' => $photo->uploaded_by,
                'created_at' => $photo->created_at,
            ];
        });

        return response()->json([
            'data' => $photos,
        ]);
    }

    /**
     * Upload photographs for an existing asset.
     */
    public function store(Request $request, IndividualAsset $asset)
    {
        $validated = $request->validate([
            'photos' => ['required', 'array', 'min:1', 'max:10'],
            'photos.*' => [
                'required',
                'image',
                'mimes:jpg,jpeg,png,webp',
                'max:5120',
            ],
            'caption' => ['nullable', 'string', 'max:255'],
        ]);

        $uploadedPhotos = [];

        foreach ($request->file('photos') as $file) {
            $path = $file->store(
                'assets/' . $asset->id,
                'public'
            );

            $photo = AssetPhoto::create([
                'individual_asset_id' => $asset->id,
                'photo_path' => $path,
                'caption' => $validated['caption'] ?? null,
                'uploaded_by' => $request->user()->id,
            ]);

            $uploadedPhotos[] = [
                'id' => $photo->id,
                'photo_path' => $photo->photo_path,
                'url' => Storage::disk('public')->url($photo->photo_path),
                'caption' => $photo->caption,
            ];
        }

        return response()->json([
            'message' => 'Asset photographs uploaded successfully.',
            'data' => $uploadedPhotos,
        ], 201);
    }
}
