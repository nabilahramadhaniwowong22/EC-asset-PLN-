<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class AssetRecord extends Model
{
    protected $fillable = [
        'asset_id',
        'period_id',
        'category_id',
        'location_id',
        'location_name',
        'old_inventory_number',
        'description',
        'type_brand',
        'specification_serial',
        'unit',
        'quantity',
        'acquisition_year',
        'acquisition_price',
        'price_confirmed',
        'sub_location',
        'condition',
        'usage_status',
        'pic',
        'document_reference',
        'notes',
        'photo_path',
        'verification_status',
        'verification_date',
        'inspector_name_source',
        'source_sheet',
        'source_row',
        'source_file_hash',
        'source_payload',
    ];

    protected function casts(): array
    {
        return [
            'quantity' => 'decimal:3',
            'acquisition_year' => 'integer',
            'acquisition_price' => 'decimal:2',
            'price_confirmed' => 'boolean',
            'verification_date' => 'date',
            'source_payload' => 'array',
            'updated_at' => 'datetime:Y-m-d H:i:s.u',
        ];
    }

    public function asset(): BelongsTo
    {
        return $this->belongsTo(Asset::class);
    }

    public function period(): BelongsTo
    {
        return $this->belongsTo(Period::class);
    }

    public function category(): BelongsTo
    {
        return $this->belongsTo(Category::class);
    }

    public function location(): BelongsTo
    {
        return $this->belongsTo(Location::class);
    }
}
