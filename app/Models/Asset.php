<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Asset extends Model
{
    protected $fillable = [
        'barcode',
        'registration_status',
        'registered_at',
        'archived_at',
    ];

    protected function casts(): array
    {
        return [
            'registered_at' => 'datetime',
            'archived_at' => 'datetime',
            'updated_at' => 'datetime:Y-m-d H:i:s.u',
        ];
    }

    public function scopeRegistered(Builder $query): Builder
    {
        return $query->where('registration_status', 'registered');
    }

    public function scopePending(Builder $query): Builder
    {
        return $query->where('registration_status', 'pending');
    }

    public function records(): HasMany
    {
        return $this->hasMany(AssetRecord::class);
    }

    public function stockOpnames(): HasMany
    {
        return $this->hasMany(StockOpname::class);
    }

    public function movements(): HasMany
    {
        return $this->hasMany(AssetMovement::class);
    }
}
