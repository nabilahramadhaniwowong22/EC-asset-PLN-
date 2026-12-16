<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Location extends Model
{
    protected $fillable = [
        'code',
        'name',
        'is_active',
    ];

    protected function casts(): array
    {
        return [
            'is_active' => 'boolean',
            'updated_at' => 'datetime:Y-m-d H:i:s.u',
        ];
    }

    public function assetRecords(): HasMany
    {
        return $this->hasMany(AssetRecord::class);
    }

    public function stockOpnames(): HasMany
    {
        return $this->hasMany(StockOpname::class);
    }

    public function movementsFrom(): HasMany
    {
        return $this->hasMany(AssetMovement::class, 'from_location_id');
    }

    public function movementsTo(): HasMany
    {
        return $this->hasMany(AssetMovement::class, 'to_location_id');
    }
}
