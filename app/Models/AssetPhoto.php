<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class AssetPhoto extends Model
{
    protected $fillable = [
        'individual_asset_id',
        'photo_path',
        'caption',
        'uploaded_by',
    ];

    public function asset(): BelongsTo
    {
        return $this->belongsTo(
            IndividualAsset::class,
            'individual_asset_id'
        );
    }

    public function uploadedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'uploaded_by');
    }
}
