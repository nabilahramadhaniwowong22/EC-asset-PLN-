<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class StockOpname extends Model
{
    use HasFactory;

    protected $table = 'stock_opnames';

    protected $fillable = [
        'period_id',
        'asset_id',
        'asset_record_id',
        'location_id',
        'location_name',
        'sub_location',
        'category_id',
        'condition_found',
        'quantity_found',
        'pic_found',
        'verification_date',
        'approval_status',
        'photo_path',
        'notes',
        'inspector_id',
        'validated_by',
        'validated_at',
    ];

    protected function casts(): array
    {
        return [
            'quantity_found' => 'decimal:3',
            'verification_date' => 'date',
            'validated_at' => 'datetime',
        ];
    }

    public function period(): BelongsTo
    {
        return $this->belongsTo(Period::class, 'period_id');
    }

    public function asset(): BelongsTo
    {
        return $this->belongsTo(Asset::class, 'asset_id');
    }

    public function assetRecord(): BelongsTo
    {
        return $this->belongsTo(AssetRecord::class, 'asset_record_id');
    }

    public function location(): BelongsTo
    {
        return $this->belongsTo(Location::class, 'location_id');
    }

    public function category(): BelongsTo
    {
        return $this->belongsTo(Category::class, 'category_id');
    }

    public function inspector(): BelongsTo
    {
        return $this->belongsTo(User::class, 'inspector_id');
    }

    public function validator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'validated_by');
    }
}
