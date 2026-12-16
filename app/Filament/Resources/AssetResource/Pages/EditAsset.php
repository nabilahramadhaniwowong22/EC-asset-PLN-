<?php

namespace App\Filament\Resources\AssetResource\Pages;

use App\Filament\Resources\AssetResource;
use App\Models\ActivityLog;
use App\Models\Asset;
use Filament\Resources\Pages\EditRecord;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

class EditAsset extends EditRecord
{
    protected static string $resource = AssetResource::class;

    protected function getHeaderActions(): array
    {
        return [];
    }

    protected function handleRecordUpdate(Model $record, array $data): Model
    {
        return DB::transaction(function () use ($record, $data): Model {
            /** @var Asset $record */
            $oldValues = $record->only([
                'barcode',
                'registration_status',
                'registered_at',
                'archived_at',
            ]);

            if (($data['registration_status'] ?? null) === 'archived' && $record->archived_at === null) {
                $data['archived_at'] = now();
            }

            if (($data['registration_status'] ?? null) === 'registered' && $record->registered_at === null) {
                $data['registered_at'] = now();
            }

            $record->update($data);

            ActivityLog::create([
                'user_id' => Auth::id(),
                'subject_type' => 'asset',
                'subject_id' => $record->id,
                'action' => 'update_asset',
                'old_value' => $oldValues,
                'new_value' => $record->only([
                    'barcode',
                    'registration_status',
                    'registered_at',
                    'archived_at',
                ]),
            ]);

            return $record;
        });
    }
}
