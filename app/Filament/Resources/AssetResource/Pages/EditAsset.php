<?php

namespace App\Filament\Resources\AssetResource\Pages;

use App\Filament\Resources\AssetResource;
use App\Filament\Support\UnitScope;
use App\Models\ActivityLog;
use App\Models\Asset;
use App\Models\AssetRecord;
use App\Models\Location;
use App\Models\Period;
use Filament\Resources\Pages\EditRecord;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

class EditAsset extends EditRecord
{
    protected static string $resource = AssetResource::class;

    public function mount(int|string $record): void
    {
        parent::mount($record);

        /** @var Asset $asset */
        $asset = $this->record;
        $scopedLocationId = UnitScope::scopedLocationId();

        if ($scopedLocationId !== null) {
            $asset->loadMissing('records');
            $inUnit = $asset->records->contains(
                fn (AssetRecord $r): bool => (int) $r->location_id === $scopedLocationId
            );

            abort_unless($inUnit, 403, 'Aset ini berada di luar unit kerja Anda.');
        }
    }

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

    protected function afterSave(): void
    {
        $state = $this->form->getRawState();

        if (empty($state['snapshot_period_id']) || blank($state['snapshot_description'] ?? null)) {
            return;
        }

        /** @var Asset $asset */
        $asset = $this->record;
        $scopedLocationId = UnitScope::scopedLocationId();

        DB::transaction(function () use ($asset, $state, $scopedLocationId): void {
            $periodId = (int) $state['snapshot_period_id'];
            $periodYear = Period::query()->whereKey($periodId)->value('year');
            $description = trim((string) $state['snapshot_description']);

            $locationId = $scopedLocationId ?? (! empty($state['snapshot_location_id']) ? (int) $state['snapshot_location_id'] : null);
            $locationName = $locationId
                ? Location::query()->whereKey($locationId)->value('name')
                : null;

            $isAdditional = (bool) ($state['snapshot_is_additional'] ?? false);
            $photoPath = filled($state['snapshot_photo_path'] ?? null) ? $state['snapshot_photo_path'] : null;

            $existing = AssetRecord::query()
                ->where('asset_id', $asset->id)
                ->where('period_id', $periodId)
                ->first();

            $payload = [
                'location_id' => $locationId,
                'location_name' => $locationName,
                'category_id' => $state['snapshot_category_id'] ?? null,
                'description' => $description,
                'quantity' => $state['snapshot_quantity'] ?? null,
                'unit' => filled($state['snapshot_unit'] ?? null) ? trim((string) $state['snapshot_unit']) : null,
                'condition' => filled($state['snapshot_condition'] ?? null) ? trim((string) $state['snapshot_condition']) : null,
                'pic' => filled($state['snapshot_pic'] ?? null) ? trim((string) $state['snapshot_pic']) : null,
            ];

            if ($isAdditional) {
                $payload['source_sheet'] = 'additional_field';
            }

            if ($photoPath !== null) {
                $payload['photo_path'] = $photoPath;
            }

            if ($existing) {
                if ($scopedLocationId !== null && $existing->location_id !== null && (int) $existing->location_id !== $scopedLocationId) {
                    abort(403, 'Snapshot periode ini milik unit lain dan tidak dapat diubah.');
                }

                $oldRecord = $existing->only(array_keys($payload));
                $existing->update($payload);

                ActivityLog::create([
                    'user_id' => Auth::id(),
                    'subject_type' => 'asset_record',
                    'subject_id' => $existing->id,
                    'action' => 'update_snapshot_from_edit_asset',
                    'old_value' => array_merge($oldRecord, ['period_year' => $periodYear]),
                    'new_value' => array_merge($existing->only(array_keys($payload)), [
                        'period_year' => $periodYear,
                        'location_id' => $locationId,
                        'has_photo' => filled($existing->photo_path),
                    ]),
                ]);

                return;
            }

            $created = $asset->records()->create(array_merge($payload, [
                'period_id' => $periodId,
                'verification_status' => 'pending',
            ]));

            ActivityLog::create([
                'user_id' => Auth::id(),
                'subject_type' => 'asset_record',
                'subject_id' => $created->id,
                'action' => 'create_snapshot_from_edit_asset',
                'old_value' => null,
                'new_value' => [
                    'asset_id' => $asset->id,
                    'period_id' => $created->period_id,
                    'period_year' => $periodYear,
                    'location_id' => $locationId,
                    'description' => $created->description,
                    'has_photo' => $photoPath !== null,
                    'photo_path' => $photoPath,
                    'verification_status' => $created->verification_status,
                ],
            ]);
        });
    }
}
