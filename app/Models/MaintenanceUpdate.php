<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class MaintenanceUpdate extends Model
{
    public const UPDATED_AT = null;

    protected $fillable = [
        'maintenance_request_id',
        'maintenance_assignment_id',
        'user_id',
        'event_type',
        'old_status',
        'new_status',
        'remarks',
        'action_taken',
    ];

    protected function casts(): array
    {
        return [
            'created_at' => 'datetime',
        ];
    }

    public function maintenanceRequest(): BelongsTo
    {
        return $this->belongsTo(MaintenanceRequest::class);
    }

    public function assignment(): BelongsTo
    {
        return $this->belongsTo(
            MaintenanceAssignment::class,
            'maintenance_assignment_id'
        );
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function photos(): HasMany
    {
        return $this->hasMany(MaintenancePhoto::class);
    }
}