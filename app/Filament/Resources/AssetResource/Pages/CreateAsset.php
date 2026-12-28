<?php

namespace App\Filament\Resources\AssetResource\Pages;

use App\Filament\Resources\AssetResource;
use App\Filament\Support\UnitScope;
use App\Models\ActivityLog;
use App\Models\Asset;
use App\Models\Location;
use App\Models\Period;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\CreateRecord;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

class CreateAsset extends CreateRecord
{
    protected static string $resource = AssetResource::class;

    protected function mutateFormDataBeforeCreate(array $data): array
    {
        $status = $data['registration_status'] ?? 'registered';

        if ($status === 'registered' && empty($data['registered_at'])) {
            $data['registered_at'] = now();
        }

        if ($status === 'archived' && empty($data['archived_at'])) {
            $data['archived_at'] = now();
        }

        return $data;
    }

    protected function afterCreate(): void
    {
        /** @var Asset $asset */
        $asset = $this->record;
        $state = $this->form->getRawState();
        $scopedLocationId = UnitScope::scopedLocationId();

        $isAdditional = ($asset->registration_status === 'pending')
            || ! empty($state['snapshot_is_additional']);

        // Hanya buat AssetRecord jika minimal Periode dan Deskripsi pada Tier 2 diisi
        if (empty($state['snapshot_period_id']) || blank($state['snapshot_description'] ?? null)) {
            if ($isAdditional) {
                ActivityLog::create([
                    'user_id' => Auth::id(),
                    'subject_type' => 'asset',
                    'subject_id' => $asset->id,
                    'action' => 'create_additional_asset',
                    'old_value' => null,
                    'new_value' => [
                        'asset_id' => $asset->id,
                        'location_id' => $scopedLocationId,
                        'registration_status' => $asset->registration_status,
                        'source_sheet' => 'additional_field',
                        'origin' => 'create_asset_page',
                    ],
                ]);
            }

            return;
        }

        $period = Period::query()->find((int) $state['snapshot_period_id']);
        if (! $period) {
            return;
        }

        if ($period->status === 'closed') {
            Notification::make()
                ->title('Snapshot dilewati')
                ->body("Periode {$period->year} sudah ditutup; aset tetap tersimpan.")
                ->warning()
                ->send();

            return;
        }

        DB::transaction(function () use ($asset, $state, $period, $isAdditional, $scopedLocationId): void {
            $locationId = $scopedLocationId
                ?? (! empty($state['snapshot_location_id']) ? (int) $state['snapshot_location_id'] : null);

            $locationName = $locationId
                ? Location::query()->whereKey($locationId)->value('name')
                : null;

            $photoPath = filled($state['snapshot_photo_path'] ?? null)
                ? $state['snapshot_photo_path']
                : null;

            $sourceSheet = $isAdditional ? 'additional_field' : 'manual_2tier';
            $description = trim((string) $state['snapshot_description']);

            $record = $asset->records()->create([
                'period_id' => $period->id,
                'location_id' => $locationId,
                'location_name' => $locationName,
                'category_id' => $state['snapshot_category_id'] ?? null,
                'description' => $description,
                'quantity' => $state['snapshot_quantity'] ?? ($isAdditional ? 1 : null),
                'unit' => filled($state['snapshot_unit'] ?? null)
                    ? trim((string) $state['snapshot_unit'])
                    : ($isAdditional ? 'UNIT' : null),
                'condition' => filled($state['snapshot_condition'] ?? null) ? trim((string) $state['snapshot_condition']) : null,
                'pic' => filled($state['snapshot_pic'] ?? null) ? trim((string) $state['snapshot_pic']) : null,
                'photo_path' => $photoPath,
                'verification_status' => 'pending',
                'source_sheet' => $sourceSheet,
                'source_payload' => [
                    'origin' => 'create_asset_page',
                    'created_by' => Auth::id(),
                    'barcode' => $asset->barcode,
                    'description' => $description,
                ],
            ]);

            ActivityLog::create([
                'user_id' => Auth::id(),
                'subject_type' => 'asset_record',
                'subject_id' => $record->id,
                'action' => $isAdditional ? 'create_additional_asset' : 'create_initial_snapshot',
                'old_value' => null,
                'new_value' => [
                    'asset_id' => $asset->id,
                    'period_id' => $record->period_id,
                    'period_year' => $period->year,
                    'location_id' => $locationId,
                    'description' => $record->description,
                    'has_photo' => $photoPath !== null,
                    'photo_path' => $photoPath,
                    'verification_status' => $record->verification_status,
                    'source_sheet' => $sourceSheet,
                ],
            ]);
        });
    }
}
