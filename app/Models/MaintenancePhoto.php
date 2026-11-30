<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class MaintenancePhoto extends Model
{
    public const UPDATED_AT = null;
    public const CREATED_AT = null;

    public const TYPE_BEFORE = 'before';
    public const TYPE_INSPECTION = 'inspection';
    public const TYPE_COMPLETION = 'completion';
    public const TYPE_VERIFICATION = 'verification';

    protected $fillable = [
        'maintenance_request_id',
        'maintenance_update_id',
        'uploaded_by',
        'photo_type',
        'file_path',
        'original_filename',
        'mime_type',
        'file_size',
        'caption',
        'uploaded_at',
    ];

    protected function casts(): array
    {
        return [
            'file_size' => 'integer',
            'uploaded_at' => 'datetime',
        ];
    }

    public function maintenanceRequest(): BelongsTo
    {
        return $this->belongsTo(MaintenanceRequest::class);
    }

    public function maintenanceUpdate(): BelongsTo
    {
        return $this->belongsTo(
            MaintenanceUpdate::class,
            'maintenance_update_id'
        );
    }

    public function uploader(): BelongsTo
    {
        return $this->belongsTo(User::class, 'uploaded_by');
    }
}