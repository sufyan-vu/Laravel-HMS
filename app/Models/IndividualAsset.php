<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;


class IndividualAsset extends Model
{
    use SoftDeletes;

    public const CONDITION_GOOD = 'good';
    public const CONDITION_FAIR = 'fair';
    public const CONDITION_DAMAGED = 'damaged';
    public const CONDITION_NON_FUNCTIONAL = 'non_functional';

    public const STATUS_ACTIVE = 'active';
    public const STATUS_IN_REPAIR = 'in_repair';
    public const STATUS_RETIRED = 'retired';
    public const STATUS_LOST = 'lost';

    protected $fillable = [
        'inventory_item_id',
        'barcode',
        'serial_number',
        'location_id',
        'department_id',
        'condition',
        'status',
        'purchase_date',
        'warranty_expiry',
        'notes',
        'registered_by',
    ];

    protected function casts(): array
    {
        return [
            'purchase_date' => 'date',
            'warranty_expiry' => 'date',
        ];
    }

    public function inventoryItem(): BelongsTo
    {
        return $this->belongsTo(InventoryItem::class);
    }

    public function location(): BelongsTo
    {
        return $this->belongsTo(Location::class);
    }

    public function department(): BelongsTo
    {
        return $this->belongsTo(Department::class);
    }

    public function registeredBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'registered_by');
    }

public function movements(): HasMany
{
    return $this->hasMany(AssetMovement::class, 'individual_asset_id')
        ->orderByDesc('moved_at')
        ->orderByDesc('id');
}

public function photos(): HasMany
{
    return $this->hasMany(AssetPhoto::class, 'individual_asset_id')
        ->latest();
}
}
