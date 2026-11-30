<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class InventoryItem extends Model
{
    use SoftDeletes;

    public const TYPE_CONSUMABLE = 'consumable';
    public const TYPE_NON_CONSUMABLE = 'non_consumable';

    public const TRACKING_INDIVIDUAL = 'individual';
    public const TRACKING_BULK = 'bulk';

    protected $fillable = [
        'category_id',
        'image_path',
        'code',
        'name',
        'description',
        'item_type',
        'tracking_method',
        'unit_of_measure',
        'minimum_stock_level',
        'manufacturer',
        'model_number',
        'is_active',
    ];

    protected function casts(): array
    {
        return [
            'is_active' => 'boolean',
            'minimum_stock_level' => 'decimal:3',
        ];
    }

    public function category(): BelongsTo
    {
        return $this->belongsTo(ItemCategory::class, 'category_id');
    }

    public function assets(): HasMany
    {
        return $this->hasMany(IndividualAsset::class);
    }
}