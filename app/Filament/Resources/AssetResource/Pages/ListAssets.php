<?php

namespace App\Filament\Resources\AssetResource\Pages;

use App\Filament\Resources\AssetResource;
use App\Filament\Support\UnitScope;
use App\Models\ActivityLog;
use App\Models\Asset;
use App\Models\AssetRecord;
use App\Models\Location;
use App\Models\Period;
use App\Models\User;
use Filament\Actions;
use Filament\Forms;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\ListRecords;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use RuntimeException;

class ListAssets extends ListRecords
{
    protected static string $resource = AssetResource::class;

    public function getTabs(): array
    {
        return [
            'all' => ListRecords\Tab::make('Semua'),
            'additional' => ListRecords\Tab::make('Barang Tambahan (Pending)')
                ->modifyQueryUsing(function (Builder $query): Builder {
                    return $query->where(function (Builder $q): void {
                        $q->where('registration_status', 'pending')
                            ->orWhereHas('records', function (Builder $r): void {
                                $r->where('source_sheet', 'additional_field');
                            });
                    });
                }),
            'registered' => ListRecords\Tab::make('Terdaftar')
                ->modifyQueryUsing(fn (Builder $query): Builder => $query->where('registration_status', 'registered')),
            'archived' => ListRecords\Tab::make('Diarsipkan')
                ->modifyQueryUsing(fn (Builder $query): Builder => $query->where('registration_status', 'archived')),
        ];
    }

    protected function getHeaderActions(): array
    {
        $scopedLocationId = UnitScope::scopedLocationId();

        return [
            Actions\CreateAction::make(),

            Actions\Action::make('quickAdditionalAsset')
                ->label('Input Barang Tambahan')
                ->icon('heroicon-o-plus-circle')
                ->color('warning')
                ->form([
                    Forms\Components\TextInput::make('barcode')
                        ->label('Nomor Barcode / Kode Temuan')
                        ->maxLength(50)
                        ->helperText('Kosongkan jika belum ada barcode resmi.'),
                    Forms\Components\Select::make('period_id')
                        ->label('Periode')
                        ->options(fn () => Period::query()
                            ->where('status', 'active')
                            ->orderByDesc('year')
                            ->get()
                            ->mapWithKeys(fn (Period $p): array => [$p->id => "{$p->year} ({$p->status})"])
                            ->all())
                        ->default(fn () => Period::query()->where('status', 'active')->orderByDesc('year')->value('id'))
                        ->required(),
                    Forms\Components\Select::make('location_id')
                        ->label('Unit / Lokasi')
                        ->options(fn (): array => UnitScope::locationOptions())
                        ->default(fn (): ?int => UnitScope::defaultLocationId())
                        ->disabled($scopedLocationId !== null)
                        ->dehydrated(true)
                        ->required($scopedLocationId !== null)
                        ->searchable()
                        ->preload(),
                    Forms\Components\TextInput::make('description')
                        ->label('Deskripsi Barang Tambahan')
                        ->required()
                        ->maxLength(255),
                    Forms\Components\TextInput::make('old_inventory_number')
                        ->label('No. Inventaris Lama / Referensi')
                        ->maxLength(120),
                    Forms\Components\TextInput::make('quantity')
                        ->label('Jumlah')
                        ->numeric()
                        ->minValue(0.001)
                        ->step('0.001')
                        ->default(1)
                        ->required(),
                    Forms\Components\TextInput::make('unit')
                        ->label('Satuan')
                        ->default('UNIT')
                        ->maxLength(30)
                        ->required(),
                    Forms\Components\TextInput::make('condition')
                        ->label('Kondisi')
                        ->default('Baik')
                        ->maxLength(100),
                    Forms\Components\FileUpload::make('photo_path')
                        ->label('Foto Bukti Lapangan')
                        ->image()
                        ->disk('public')
                        ->directory('asset-photos')
                        ->imageEditor()
                        ->maxSize(5120)
                        ->required(function (): bool {
                            $user = Auth::user();

                            return ! ($user instanceof User && (bool) $user->is_active && $user->role === 'admin');
                        })
                        ->helperText('Wajib untuk petugas lapangan dan admin unit; admin pusat dapat mengosongkan jika darurat.'),
                ])
                ->action(function (array $data): void {
                    try {
                        $result = DB::transaction(function () use ($data): array {
                            $user = Auth::user();
                            $isAdmin = $user instanceof User && (bool) $user->is_active && $user->role === 'admin';
                            $scopedLocationId = UnitScope::scopedLocationId();

                            /** @var Period $period */
                            $period = Period::query()->whereKey($data['period_id'])->lockForUpdate()->firstOrFail();
                            if ($period->status === 'closed') {
                                throw new RuntimeException("Periode {$period->year} sudah ditutup.");
                            }

                            $effectiveLocationId = $scopedLocationId ?? (! empty($data['location_id']) ? (int) $data['location_id'] : null);

                            if ($scopedLocationId !== null && ! empty($data['location_id']) && (int) $data['location_id'] !== $scopedLocationId) {
                                throw new RuntimeException('Lokasi barang tambahan harus sesuai dengan unit kerja Anda.');
                            }

                            $barcode = filled($data['barcode'] ?? null) ? trim((string) $data['barcode']) : null;
                            if ($barcode !== null && Asset::query()->where('barcode', $barcode)->exists()) {
                                throw new RuntimeException("Barcode \"{$barcode}\" sudah terdaftar pada aset lain.");
                            }

                            $oldInv = filled($data['old_inventory_number'] ?? null)
                                ? trim((string) $data['old_inventory_number'])
                                : null;

                            if ($oldInv !== null) {
                                $duplicateRecord = AssetRecord::query()
                                    ->where('period_id', $period->id)
                                    ->whereRaw('LOWER(TRIM(old_inventory_number)) = ?', [mb_strtolower($oldInv)])
                                    ->first();

                                if ($duplicateRecord) {
                                    throw new RuntimeException(
                                        "No. Inventaris Lama \"{$oldInv}\" sudah tercatat pada periode {$period->year} (Aset #{$duplicateRecord->asset_id})."
                                    );
                                }
                            }

                            $locationName = $effectiveLocationId !== null
                                ? Location::query()->whereKey($effectiveLocationId)->value('name')
                                : null;

                            /** @var Asset $asset */
                            $asset = Asset::create([
                                'barcode' => $barcode,
                                'registration_status' => $isAdmin ? 'registered' : 'pending',
                                'registered_at' => $isAdmin ? now() : null,
                            ]);

                            $record = $asset->records()->create([
                                'period_id' => $period->id,
                                'location_id' => $effectiveLocationId,
                                'location_name' => $locationName,
                                'old_inventory_number' => $oldInv,
                                'description' => trim((string) $data['description']),
                                'quantity' => $data['quantity'] ?? 1,
                                'unit' => filled($data['unit'] ?? null) ? trim((string) $data['unit']) : 'UNIT',
                                'condition' => filled($data['condition'] ?? null) ? trim((string) $data['condition']) : 'Baik',
                                'photo_path' => $data['photo_path'] ?? null,
                                'source_sheet' => 'additional_field',
                                'verification_status' => 'pending',
                                'source_payload' => [
                                    'origin' => 'list_assets_quick_modal',
                                    'created_by' => Auth::id(),
                                    'barcode' => $barcode,
                                    'old_inventory_number' => $oldInv,
                                ],
                            ]);

                            ActivityLog::create([
                                'user_id' => Auth::id(),
                                'subject_type' => 'asset',
                                'subject_id' => $asset->id,
                                'action' => 'create_additional_asset',
                                'old_value' => null,
                                'new_value' => [
                                    'asset_id' => $asset->id,
                                    'record_id' => $record->id,
                                    'location_id' => $effectiveLocationId,
                                    'period_year' => $period->year,
                                    'registration_status' => $asset->registration_status,
                                    'source_sheet' => 'additional_field',
                                    'origin' => 'list_assets_quick_modal',
                                ],
                            ]);

                            return [
                                'asset_id' => $asset->id,
                                'status' => $asset->registration_status,
                            ];
                        });

                        Notification::make()
                            ->title('Barang tambahan berhasil disimpan')
                            ->body("ID Aset #{$result['asset_id']} tersimpan ({$result['status']}).")
                            ->success()
                            ->send();
                    } catch (\Throwable $e) {
                        Notification::make()
                            ->title('Gagal menyimpan barang tambahan')
                            ->body($e->getMessage())
                            ->danger()
                            ->send();
                    }
                }),
        ];
    }
}
