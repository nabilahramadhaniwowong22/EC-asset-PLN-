<?php

namespace App\Filament\Resources\StockOpnameResource\Pages;

use App\Filament\Resources\StockOpnameResource;
use App\Filament\Support\UnitScope;
use App\Models\ActivityLog;
use App\Models\AssetMovement;
use App\Models\AssetRecord;
use Filament\Resources\Pages\EditRecord;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

class EditStockOpname extends EditRecord
{
    protected static string $resource = StockOpnameResource::class;

    protected function handleRecordUpdate(Model $record, array $data): Model
    {
        return DB::transaction(function () use ($record, $data): Model {
            /** @var \App\Models\StockOpname $record */
            $scopedLocationId = UnitScope::scopedLocationId();
            if ($scopedLocationId !== null) {
                $data['location_id'] = $scopedLocationId;
            }

            $oldValues = $record->only([
                'condition_found',
                'quantity_found',
                'location_id',
                'location_name',
                'pic_found',
                'approval_status',
                'photo_path',
            ]);

            $assetRecord = null;
            $prevLocationId = null;
            $prevLocationName = null;
            $prevCondition = null;
            $prevPic = null;

            if ($record->asset_record_id) {
                $assetRecord = AssetRecord::query()->whereKey($record->asset_record_id)->lockForUpdate()->first();
                if ($assetRecord) {
                    $prevLocationId = $assetRecord->location_id;
                    $prevLocationName = $assetRecord->location_name;
                    $prevCondition = $assetRecord->condition;
                    $prevPic = $assetRecord->pic;
                }
            }

            $record->update($data);

            if ($assetRecord) {
                $nextLocationId = $scopedLocationId ?? ($record->location_id ?? $prevLocationId);
                $nextLocationName = $record->location_name ?? $prevLocationName;
                $nextCondition = $record->condition_found ?? $prevCondition;
                $nextPic = $record->pic_found ?? $prevPic;

                $locationChanged = ($prevLocationId !== $nextLocationId)
                    || (($prevLocationName ?? '') !== ($nextLocationName ?? ''));
                $conditionChanged = ($prevCondition ?? '') !== ($nextCondition ?? '');
                $picChanged = ($prevPic ?? '') !== ($nextPic ?? '');

                $verificationDate = $record->verification_date?->format('Y-m-d');
                $assetRecordUpdate = [
                    'location_id' => $nextLocationId,
                    'location_name' => $nextLocationName,
                    'sub_location' => $record->sub_location ?? $assetRecord->sub_location,
                    'category_id' => $record->category_id ?? $assetRecord->category_id,
                    'condition' => $nextCondition,
                    'quantity' => $record->quantity_found ?? $assetRecord->quantity,
                    'pic' => $nextPic,
                    'verification_date' => $verificationDate,
                    'verification_status' => $verificationDate ? 'verified' : 'date_missing',
                ];

                if (filled($record->photo_path)) {
                    $assetRecordUpdate['photo_path'] = $record->photo_path;
                }

                $assetRecord->update($assetRecordUpdate);

                if ($locationChanged || $conditionChanged || $picChanged) {
                    AssetMovement::create([
                        'asset_id' => $assetRecord->asset_id,
                        'period_id' => $assetRecord->period_id,
                        'from_location_id' => $prevLocationId,
                        'to_location_id' => $nextLocationId,
                        'from_condition' => $prevCondition,
                        'to_condition' => $nextCondition,
                        'from_pic' => $prevPic,
                        'to_pic' => $nextPic,
                        'moved_at' => now(),
                        'notes' => $record->notes ?? 'Perubahan melalui Edit Stock Opname',
                        'created_by' => Auth::id(),
                    ]);
                }
            }

            ActivityLog::create([
                'user_id' => Auth::id(),
                'subject_type' => 'stock_opname',
                'subject_id' => $record->id,
                'action' => 'update_stock_opname',
                'old_value' => $oldValues,
                'new_value' => array_merge(
                    $record->only([
                        'condition_found',
                        'quantity_found',
                        'location_id',
                        'location_name',
                        'pic_found',
                        'approval_status',
                        'photo_path',
                    ]),
                    ['has_photo' => filled($record->photo_path)]
                ),
            ]);

            return $record;
        });
    }
}
