<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasOne;

class StockOpname extends Model
{
    protected $fillable = [
        'asset_id',
        'period_id',
        'inspector_id',
        'validator_id',
        'submission_type',
        'proposed_barcode',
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
        'inspection_date',
        'approval_status',
        'approved_at',
        'revision_notes',
        'submitted_at',
        'base_record_updated_at',
    ];

    protected function casts(): array
    {
        return [
            'quantity' => 'decimal:3',
            'acquisition_year' => 'integer',
            'acquisition_price' => 'decimal:2',
            'price_confirmed' => 'boolean',
            'inspection_date' => 'date',
            'approved_at' => 'datetime',
            'submitted_at' => 'datetime',
            'base_record_updated_at' => 'datetime:Y-m-d H:i:s.u',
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

    public function inspector(): BelongsTo
    {
        return $this->belongsTo(User::class, 'inspector_id');
    }

    public function validator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'validator_id');
    }

    public function category(): BelongsTo
    {
        return $this->belongsTo(Category::class);
    }

    public function location(): BelongsTo
    {
        return $this->belongsTo(Location::class);
    }

    public function movement(): HasOne
    {
        return $this->hasOne(AssetMovement::class);
    }
}
