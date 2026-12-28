<?php

namespace App\Filament\Resources\StockOpnameResource\Pages;

use App\Filament\Resources\StockOpnameResource;
use App\Filament\Support\UnitScope;
use App\Models\ActivityLog;
use App\Models\AssetMovement;
use App\Models\AssetRecord;
use Filament\Resources\Pages\CreateRecord;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

class CreateStockOpname extends CreateRecord
{
    protected static string $resource = StockOpnameResource::class;

    protected function handleRecordCreation(array $data): Model
    {
        return DB::transaction(function () use ($data): Model {
            $scopedLocationId = UnitScope::scopedLocationId();
            if ($scopedLocationId !== null) {
                $data['location_id'] = $scopedLocationId;
            }

            $data['inspector_id'] = $data['inspector_id'] ?? Auth::id();
            $data['approval_status'] = $data['approval_status'] ?? 'pending';

            $record = AssetRecord::query()
                ->where('period_id', $data['period_id'])
                ->where('asset_id', $data['asset_id'])
                ->lockForUpdate()
                ->first();

            if ($record) {
                $data['asset_record_id'] = $record->id;

                $prevLocationId = $record->location_id;
                $prevLocationName = $record->location_name;
                $prevCondition = $record->condition;
                $prevPic = $record->pic;

                $nextLocationId = $scopedLocationId ?? ($data['location_id'] ?? $prevLocationId);
                $nextLocationName = $data['location_name'] ?? $prevLocationName;
                $nextCondition = $data['condition_found'] ?? $prevCondition;
                $nextPic = $data['pic_found'] ?? $prevPic;

                $locationChanged = ($prevLocationId !== $nextLocationId)
                    || (($prevLocationName ?? '') !== ($nextLocationName ?? ''));
                $conditionChanged = ($prevCondition ?? '') !== ($nextCondition ?? '');
                $picChanged = ($prevPic ?? '') !== ($nextPic ?? '');

                $verificationDate = $data['verification_date'] ?? null;
                $recordUpdate = [
                    'location_id' => $nextLocationId,
                    'location_name' => $nextLocationName,
                    'sub_location' => $data['sub_location'] ?? $record->sub_location,
                    'category_id' => $data['category_id'] ?? $record->category_id,
                    'condition' => $nextCondition,
                    'quantity' => $data['quantity_found'] ?? $record->quantity,
                    'pic' => $nextPic,
                    'verification_date' => $verificationDate,
                    'verification_status' => $verificationDate ? 'verified' : 'date_missing',
                ];

                if (filled($data['photo_path'] ?? null)) {
                    $recordUpdate['photo_path'] = $data['photo_path'];
                }

                $record->update($recordUpdate);

                if ($locationChanged || $conditionChanged || $picChanged) {
                    AssetMovement::create([
                        'asset_id' => $record->asset_id,
                        'period_id' => $record->period_id,
                        'from_location_id' => $prevLocationId,
                        'to_location_id' => $nextLocationId,
                        'from_condition' => $prevCondition,
                        'to_condition' => $nextCondition,
                        'from_pic' => $prevPic,
                        'to_pic' => $nextPic,
                        'moved_at' => now(),
                        'notes' => $data['notes'] ?? 'Pembaruan melalui Stock Opname',
                        'created_by' => Auth::id(),
                    ]);
                }
            }

            /** @var \App\Models\StockOpname $opname */
            $opname = static::getModel()::create($data);

            ActivityLog::create([
                'user_id' => Auth::id(),
                'subject_type' => 'stock_opname',
                'subject_id' => $opname->id,
                'action' => 'create_stock_opname',
                'old_value' => null,
                'new_value' => array_merge(
                    $opname->only([
                        'period_id',
                        'asset_id',
                        'location_id',
                        'condition_found',
                        'quantity_found',
                        'approval_status',
                    ]),
                    ['has_photo' => filled($opname->photo_path)]
                ),
            ]);

            return $opname;
        });
    }
}
