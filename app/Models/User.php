<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Laravel\Sanctum\HasApiTokens;
use Illuminate\Database\Eloquent\Relations\HasMany;


class User extends Authenticatable
{
    use HasApiTokens, HasFactory, Notifiable, SoftDeletes;

    protected $fillable = [
        'employee_id',
        'name',
        'email',
        'phone',
        'designation',
        'password',
        'is_active',
    ];

    protected $hidden = [
        'password',
        'remember_token',
    ];

    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
            'is_active' => 'boolean',
            'last_login_at' => 'datetime',
        ];
    }

    public function userRoles(): HasMany
    {
        return $this->hasMany(UserRole::class);
    }

    public function activeUserRoles(): HasMany
    {
        return $this->hasMany(UserRole::class)
            ->whereNull('revoked_at');
    }

    public function hasPermission(
        string $permissionName,
        ?int $departmentId = null
    ): bool {
        $query = $this->activeUserRoles();
    
        // If a department is specified, accept either:
        // 1. A global role assignment.
        // 2. A role assigned to this particular department.
        //
        // If no department is specified, check all active
        // assignments, including department-scoped assignments.
        if ($departmentId !== null) {
            $query->where(function ($q) use ($departmentId) {
                $q->whereNull('department_id')
                    ->orWhere('department_id', $departmentId);
            });
        }
        
        return $query
            ->whereHas('role', function ($roleQuery) use ($permissionName) {
                $roleQuery
                    ->where('is_active', true)
                    ->whereHas('permissions', function ($permissionQuery) use ($permissionName) {
                        $permissionQuery->where(
                            'permissions.name',
                            $permissionName
                        );
                    });
            })
            ->exists();
    }

    public function deviceTokens(): HasMany
{
    return $this->hasMany(DeviceToken::class);
}
}
