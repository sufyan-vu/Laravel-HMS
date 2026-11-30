<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

class MaintenanceRequest extends Model
{
    
    public const STATUS_SUBMITTED = 'submitted';
    public const STATUS_ASSIGNED = 'assigned';
    public const STATUS_ACKNOWLEDGED = 'acknowledged';
    public const STATUS_IN_PROGRESS = 'in_progress';
    public const STATUS_AWAITING_VERIFICATION = 'awaiting_verification';
    public const STATUS_VERIFIED = 'verified';
    public const STATUS_CLOSED = 'closed';
    public const STATUS_REJECTED = 'rejected';
    public const STATUS_CANCELLED = 'cancelled';

    public const PRIORITY_LOW = 'low';
    public const PRIORITY_NORMAL = 'normal';
    public const PRIORITY_HIGH = 'high';
    public const PRIORITY_URGENT = 'urgent';

    protected $fillable = [
        'reference_number',
        'title',
        'description',
        'issue_type',
        'priority',
        'status',
        'individual_asset_id',
        'location_id',
        'department_id',
        'reported_by',
        'submitted_at',
        'verified_at',
        'verified_by',
        'closed_at',
        'closed_by',
        'closure_remarks',
    ];

    protected function casts(): array
    {
        return [
            'submitted_at' => 'datetime',
            'verified_at' => 'datetime',
            'closed_at' => 'datetime',
        ];
    }

    public function asset(): BelongsTo
    {
        return $this->belongsTo(IndividualAsset::class, 'individual_asset_id');
    }

    public function location(): BelongsTo
    {
        return $this->belongsTo(Location::class);
    }

    public function department(): BelongsTo
    {
        return $this->belongsTo(Department::class);
    }

    public function reporter(): BelongsTo
    {
        return $this->belongsTo(User::class, 'reported_by');
    }

    public function verifier(): BelongsTo
    {
        return $this->belongsTo(User::class, 'verified_by');
    }

    public function closer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'closed_by');
    }

    public function assignments(): HasMany
    {
        return $this->hasMany(MaintenanceAssignment::class)
            ->orderByDesc('assigned_at');
    }

    public function activeAssignment(): HasOne
    {
        return $this->hasOne(MaintenanceAssignment::class)
            ->whereNull('released_at')
            ->latestOfMany('id');
    }

    public function updates(): HasMany
    {
        return $this->hasMany(MaintenanceUpdate::class)
            ->orderBy('created_at');
    }

    public function photos(): HasMany
    {
        return $this->hasMany(MaintenancePhoto::class)
            ->orderBy('uploaded_at');
    }
}