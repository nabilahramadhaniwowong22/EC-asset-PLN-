<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

class User extends Authenticatable
{
    use HasFactory, Notifiable;

    protected $fillable = [
        'name',
        'email',
        'password',
        'role',
        'location_id',
        'is_active',
    ];

    protected $hidden = [
        'password',
        'remember_token',
    ];

    protected function casts(): array
    {
        return [
            'password' => 'hashed',
            'is_active' => 'boolean',
            'updated_at' => 'datetime:Y-m-d H:i:s.u',
        ];
    }

    public function location(): BelongsTo
    {
        return $this->belongsTo(Location::class);
    }

    public function isAdmin(): bool
    {
        return $this->is_active && $this->role === 'admin';
    }

    public function isGlobalAdmin(): bool
    {
        return $this->isAdmin();
    }

    public function isUnitAdmin(): bool
    {
        return $this->is_active && in_array($this->role, ['unit_admin', 'admin_unit'], true);
    }

    public function canViewAllUnits(): bool
    {
        return $this->isGlobalAdmin();
    }

    public function isPetugas(): bool
    {
        return $this->is_active && $this->role === 'petugas';
    }

    public function stockOpnamesAsInspector(): HasMany
    {
        return $this->hasMany(StockOpname::class, 'inspector_id');
    }

    public function stockOpnamesAsValidator(): HasMany
    {
        return $this->hasMany(StockOpname::class, 'validator_id');
    }

    public function activityLogs(): HasMany
    {
        return $this->hasMany(ActivityLog::class, 'user_id');
    }
}
