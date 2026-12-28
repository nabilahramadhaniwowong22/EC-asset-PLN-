<?php

namespace App\Filament\Resources;

use App\Filament\Resources\AssetResource\Pages;
use App\Filament\Support\UnitScope;
use App\Models\ActivityLog;
use App\Models\Asset;
use App\Models\AssetRecord;
use App\Models\Category;
use App\Models\Period;
use App\Models\User;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Infolists;
use Filament\Infolists\Infolist;
use Filament\Notifications\Notification;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Livewire\Component;

class AssetResource extends Resource
{
    protected static ?string $model = Asset::class;

    protected static ?string $navigationIcon = 'heroicon-o-cube';

    protected static ?string $navigationGroup = 'Operasional';

    protected static ?string $navigationLabel = 'Data Aset';

    protected static ?string $modelLabel = 'Aset';

    protected static ?string $pluralModelLabel = 'Data Aset';

    private static function canManageAssetRecord(Asset $record): bool
    {
        $user = Auth::user();
        if (! $user instanceof User || ! (bool) $user->is_active) {
            return false;
        }

        if ($user->role === 'admin') {
            return true;
        }

        if (in_array($user->role, ['unit_admin', 'admin_unit'], true) && $user->location_id !== null) {
            $record->loadMissing('records');

            return $record->records->contains(
                fn (AssetRecord $r): bool => (int) $r->location_id === (int) $user->location_id
            );
        }

        return false;
    }

    public static function getEloquentQuery(): Builder
    {
        return parent::getEloquentQuery()
            ->with(['records.period', 'records.location', 'records.category']);
    }

    public static function form(Form $form): Form
    {
        return $form
            ->schema([
                // TIER 1: Quick Capture Lapangan (Wajib)
                Forms\Components\Section::make('Tier 1 — Identitas Utama Aset (Quick Capture)')
                    ->description('Isi cepat saat pendataan: barcode dan status registrasi.')
                    ->schema([
                        Forms\Components\TextInput::make('barcode')
                            ->label('Nomor Barcode')
                            ->maxLength(50)
                            ->unique(ignoreRecord: true)
                            ->dehydrateStateUsing(fn (?string $state): ?string => filled($state) ? trim($state) : null)
                            ->helperText('Simpan sebagai teks; biarkan kosong jika belum memiliki barcode resmi.'),

                        Forms\Components\Select::make('registration_status')
                            ->label('Status Registrasi')
                            ->options([
                                'registered' => 'Terdaftar (Registered)',
                                'pending' => 'Menunggu Persetujuan (Pending)',
                                'archived' => 'Diarsipkan (Archived)',
                            ])
                            ->default('registered')
                            ->required(),
                    ])
                    ->columns(2),

                // TIER 2: Snapshot / Rekonsiliasi Awal (Opsional / Bertahap)
                Forms\Components\Section::make('Tier 2 — Snapshot & Rekonsiliasi Awal (Opsional)')
                    ->description('Opsional saat input cepat; dapat dilengkapi untuk membuat/memperbarui snapshot periode.')
                    ->collapsed()
                    ->schema([
                        Forms\Components\Select::make('snapshot_period_id')
                            ->label('Periode Snapshot')
                            ->options(fn () => Period::query()->orderByDesc('year')->pluck('year', 'id'))
                            ->searchable()
                            ->preload()
                            ->dehydrated(false),

                        Forms\Components\Select::make('snapshot_location_id')
                            ->label('Unit / Lokasi')
                            ->options(fn (): array => UnitScope::locationOptions())
                            ->default(fn (): ?int => UnitScope::defaultLocationId())
                            ->disabled(fn (): bool => UnitScope::scopedLocationId() !== null)
                            ->dehydrated(true)
                            ->searchable()
                            ->preload(),

                        Forms\Components\Select::make('snapshot_category_id')
                            ->label('Kategori')
                            ->options(fn () => Category::query()->orderBy('name')->pluck('name', 'id'))
                            ->searchable()
                            ->preload()
                            ->dehydrated(false),

                        Forms\Components\TextInput::make('snapshot_description')
                            ->label('Deskripsi Barang')
                            ->maxLength(255)
                            ->dehydrated(false),

                        Forms\Components\TextInput::make('snapshot_quantity')
                            ->label('Jumlah')
                            ->numeric()
                            ->dehydrated(false),

                        Forms\Components\TextInput::make('snapshot_unit')
                            ->label('Satuan')
                            ->maxLength(30)
                            ->dehydrated(false),

                        Forms\Components\TextInput::make('snapshot_condition')
                            ->label('Kondisi')
                            ->maxLength(100)
                            ->dehydrated(false),

                        Forms\Components\TextInput::make('snapshot_pic')
                            ->label('PIC')
                            ->maxLength(120)
                            ->dehydrated(false),

                        Forms\Components\Toggle::make('snapshot_is_additional')
                            ->label('Tandai sebagai Barang Tambahan / Temuan Lapangan')
                            ->default(false)
                            ->dehydrated(false)
                            ->columnSpanFull(),

                        Forms\Components\FileUpload::make('snapshot_photo_path')
                            ->label('Foto Bukti')
                            ->image()
                            ->disk('public')
                            ->directory('ec-assets/bukti')
                            ->dehydrated(false)
                            ->columnSpanFull(),
                    ])
                    ->columns(3),
            ]);
    }

    public static function infolist(Infolist $infolist): Infolist
    {
        return $infolist
            ->schema([
                Infolists\Components\Section::make('Identitas Aset')
                    ->schema([
                        Infolists\Components\TextEntry::make('id')->label('ID Internal'),
                        Infolists\Components\TextEntry::make('barcode')->label('Nomor Barcode')->placeholder('-'),
                        Infolists\Components\TextEntry::make('registration_status')->label('Status Registrasi')->badge(),
                        Infolists\Components\TextEntry::make('registered_at')
                            ->label('Waktu Registrasi')
                            ->dateTime('d M Y H:i', 'Asia/Makassar')
                            ->placeholder('-'),
                        Infolists\Components\TextEntry::make('archived_at')
                            ->label('Waktu Pengarsipan')
                            ->dateTime('d M Y H:i', 'Asia/Makassar')
                            ->placeholder('-'),
                    ])
                    ->columns(3),

                Infolists\Components\Section::make('Riwayat Snapshot per Periode')
                    ->schema([
                        Infolists\Components\RepeatableEntry::make('records')
                            ->label('')
                            ->schema([
                                Infolists\Components\TextEntry::make('period.year')->label('Periode'),
                                Infolists\Components\TextEntry::make('description')->label('Deskripsi Barang'),
                                Infolists\Components\TextEntry::make('category.name')->label('Kategori')->placeholder('Belum dikategorikan'),
                                Infolists\Components\TextEntry::make('location.code')->label('Kode Lokasi')->placeholder('-'),
                                Infolists\Components\TextEntry::make('location_name')->label('Nama Lokasi Periode')->placeholder('-'),
                                Infolists\Components\TextEntry::make('quantity')->label('Jumlah')->placeholder('-'),
                                Infolists\Components\TextEntry::make('unit')->label('Satuan')->placeholder('-'),
                                Infolists\Components\TextEntry::make('condition')->label('Kondisi')->placeholder('-'),
                                Infolists\Components\TextEntry::make('pic')->label('PIC')->placeholder('-'),
                                Infolists\Components\TextEntry::make('verification_status')->label('Status Verifikasi')->badge(),
                                Infolists\Components\ImageEntry::make('photo_path')
                                    ->label('Foto')
                                    ->disk('public')
                                    ->height(64)
                                    ->placeholder('-'),
                            ])
                            ->columns(6),
                    ]),
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                Tables\Columns\TextColumn::make('id')
                    ->label('ID')
                    ->sortable(),

                Tables\Columns\TextColumn::make('barcode')
                    ->label('Barcode')
                    ->searchable()
                    ->sortable()
                    ->placeholder('Tanpa Barcode')
                    ->copyable(),

                Tables\Columns\TextColumn::make('latest_description')
                    ->label('Deskripsi (Periode Terbaru)')
                    ->state(function (Asset $record): string {
                        $latest = $record->records->sortByDesc(fn (AssetRecord $r) => $r->period?->year ?? 0)->first();

                        return $latest?->description ?? '-';
                    })
                    ->searchable(query: function (Builder $query, string $search): Builder {
                        return $query->whereHas('records', fn (Builder $q) => $q->where('description', 'like', "%{$search}%"));
                    }),

                Tables\Columns\TextColumn::make('latest_location')
                    ->label('Lokasi')
                    ->state(function (Asset $record): string {
                        $latest = $record->records->sortByDesc(fn (AssetRecord $r) => $r->period?->year ?? 0)->first();
                        $code = $latest?->location?->code;
                        $name = $latest?->location_name ?? $latest?->location?->name;

                        if ($code && $name) {
                            return "{$code} - {$name}";
                        }

                        return $code ?? $name ?? '-';
                    }),

                Tables\Columns\TextColumn::make('latest_condition')
                    ->label('Kondisi')
                    ->state(function (Asset $record): string {
                        $latest = $record->records->sortByDesc(fn (AssetRecord $r) => $r->period?->year ?? 0)->first();

                        return $latest?->condition ?? '-';
                    }),

                Tables\Columns\TextColumn::make('registration_status')
                    ->label('Status Registrasi')
                    ->badge()
                    ->color(fn (string $state): string => match ($state) {
                        'registered' => 'success',
                        'pending' => 'warning',
                        'archived' => 'danger',
                        default => 'gray',
                    })
                    ->formatStateUsing(fn (string $state): string => match ($state) {
                        'registered' => 'Terdaftar',
                        'pending' => 'Pending',
                        'archived' => 'Diarsipkan',
                        default => $state,
                    })
                    ->sortable(),
            ])
            ->filters([
                Tables\Filters\SelectFilter::make('location_id')
                    ->label('Unit / Lokasi')
                    ->options(fn (): array => UnitScope::locationOptions())
                    ->searchable()
                    ->preload()
                    ->query(function (Builder $query, array $data): Builder {
                        if (empty($data['value'])) {
                            return $query;
                        }

                        return $query->whereHas('records', fn (Builder $q) => $q->where('location_id', (int) $data['value']));
                    }),

                Tables\Filters\SelectFilter::make('registration_status')
                    ->label('Status Registrasi')
                    ->options([
                        'registered' => 'Terdaftar',
                        'pending' => 'Pending',
                        'archived' => 'Diarsipkan',
                    ]),

                Tables\Filters\TernaryFilter::make('has_barcode')
                    ->label('Kepemilikan Barcode')
                    ->queries(
                        true: fn (Builder $query) => $query->whereNotNull('barcode')->where('barcode', '!=', ''),
                        false: fn (Builder $query) => $query->where(fn (Builder $q) => $q->whereNull('barcode')->orWhere('barcode', '')),
                    ),

                Tables\Filters\SelectFilter::make('period_id')
                    ->label('Ada di Periode')
                    ->options(fn () => Period::query()->orderByDesc('year')->pluck('year', 'id'))
                    ->query(function (Builder $query, array $data): Builder {
                        if (empty($data['value'])) {
                            return $query;
                        }

                        return $query->whereHas('records', fn (Builder $q) => $q->where('period_id', $data['value']));
                    }),
            ])
            ->actions([
                Tables\Actions\ViewAction::make(),
                Tables\Actions\EditAction::make()
                    ->visible(fn (Asset $record): bool => self::canManageAssetRecord($record)),
                Tables\Actions\Action::make('printLabel')
                    ->label('Cetak Label')
                    ->icon('heroicon-o-printer')
                    ->color('info')
                    ->url(fn (Asset $record): string => route('admin.labels.show', $record))
                    ->openUrlInNewTab(),
                Tables\Actions\Action::make('confirmRegistration')
                    ->label('Sahkan Aset')
                    ->icon('heroicon-o-check-badge')
                    ->color('success')
                    ->requiresConfirmation()
                    ->visible(fn (Asset $record): bool => $record->registration_status === 'pending'
                        && self::canManageAssetRecord($record))
                    ->action(function (Asset $record): void {
                        DB::transaction(function () use ($record): void {
                            $old = [
                                'registration_status' => $record->registration_status,
                                'registered_at' => $record->registered_at,
                            ];

                            $now = now();
                            $registeredAt = $record->registered_at ?? $now;

                            $record->update([
                                'registration_status' => 'registered',
                                'registered_at' => $registeredAt,
                            ]);

                            ActivityLog::create([
                                'user_id' => Auth::id(),
                                'subject_type' => 'asset',
                                'subject_id' => $record->id,
                                'action' => 'confirm_asset_registration',
                                'old_value' => $old,
                                'new_value' => [
                                    'registration_status' => 'registered',
                                    'registered_at' => $registeredAt instanceof \DateTimeInterface
                                        ? $registeredAt->format(DATE_ATOM)
                                        : (string) $registeredAt,
                                ],
                            ]);
                        });

                        Notification::make()
                            ->title('Status registrasi aset disahkan menjadi Terdaftar.')
                            ->success()
                            ->send();
                    }),
                Tables\Actions\Action::make('archiveAsset')
                    ->label('Arsipkan')
                    ->icon('heroicon-o-archive-box')
                    ->color('danger')
                    ->requiresConfirmation()
                    ->visible(function (Asset $record): bool {
                        /** @var User|null $currentUser */
                        $currentUser = Auth::user();

                        return $record->registration_status !== 'archived'
                            && ($currentUser?->can('archive', $record) ?? false);
                    })
                    ->action(function (Asset $record): void {
                        DB::transaction(function () use ($record): void {
                            $old = [
                                'registration_status' => $record->registration_status,
                                'archived_at' => $record->archived_at,
                            ];

                            $now = now();
                            $record->update([
                                'registration_status' => 'archived',
                                'archived_at' => $now,
                            ]);

                            ActivityLog::create([
                                'user_id' => Auth::id(),
                                'subject_type' => 'asset',
                                'subject_id' => $record->id,
                                'action' => 'archive_asset',
                                'old_value' => $old,
                                'new_value' => [
                                    'registration_status' => 'archived',
                                    'archived_at' => $now->toIso8601String(),
                                ],
                            ]);
                        });

                        Notification::make()
                            ->title('Aset berhasil diarsipkan tanpa menghapus riwayat.')
                            ->success()
                            ->send();
                    }),
            ])
            ->bulkActions([
                Tables\Actions\BulkActionGroup::make([
                    Tables\Actions\BulkAction::make('bulkPrintLabels')
                        ->label('Cetak Label Terpilih')
                        ->icon('heroicon-o-printer')
                        ->color('info')
                        ->deselectRecordsAfterCompletion()
                        ->action(function (Collection $records, Component $livewire): void {
                            $ids = $records
                                ->filter(fn (Model $record): bool => $record instanceof Asset)
                                ->pluck('id')
                                ->unique()
                                ->values()
                                ->all();

                            if ($ids === []) {
                                Notification::make()
                                    ->title('Tidak ada aset yang dapat dicetak.')
                                    ->warning()
                                    ->send();

                                return;
                            }

                            $url = route('admin.labels.batch', ['ids' => implode(',', $ids)]);
                            $livewire->js('window.open(' . json_encode($url) . ", '_blank', 'noopener,noreferrer')");
                        }),

                    Tables\Actions\BulkAction::make('bulkConfirmRegistration')
                        ->label('Sahkan Terpilih')
                        ->icon('heroicon-o-check-badge')
                        ->color('success')
                        ->requiresConfirmation()
                        ->visible(function (): bool {
                            $user = Auth::user();
                            if (! $user instanceof User || ! (bool) $user->is_active) {
                                return false;
                            }

                            return in_array($user->role, ['admin', 'unit_admin', 'admin_unit'], true);
                        })
                        ->action(function (Collection $records): void {
                            $count = 0;
                            $skipped = 0;

                            DB::transaction(function () use ($records, &$count, &$skipped): void {
                                foreach ($records as $asset) {
                                    if (! $asset instanceof Asset || $asset->registration_status === 'registered') {
                                        continue;
                                    }

                                    if (! self::canManageAssetRecord($asset)) {
                                        $skipped++;

                                        continue;
                                    }

                                    $old = ['registration_status' => $asset->registration_status];
                                    $registeredAt = $asset->registered_at ?? now();

                                    $asset->update([
                                        'registration_status' => 'registered',
                                        'registered_at' => $registeredAt,
                                    ]);

                                    ActivityLog::create([
                                        'user_id' => Auth::id(),
                                        'subject_type' => 'asset',
                                        'subject_id' => $asset->id,
                                        'action' => 'confirm_asset_registration',
                                        'old_value' => $old,
                                        'new_value' => [
                                            'registration_status' => 'registered',
                                            'registered_at' => $registeredAt->toIso8601String(),
                                        ],
                                    ]);

                                    $count++;
                                }
                            });

                            $body = $skipped > 0
                                ? "{$count} aset disahkan, {$skipped} dilewati karena di luar unit kerja Anda."
                                : "{$count} aset berhasil disahkan.";

                            Notification::make()
                                ->title('Pengesahan Selesai')
                                ->body($body)
                                ->success()
                                ->send();
                        }),
                ]),
            ]);
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListAssets::route('/'),
            'create' => Pages\CreateAsset::route('/create'),
            'view' => Pages\ViewAsset::route('/{record}'),
            'edit' => Pages\EditAsset::route('/{record}/edit'),
        ];
    }

    public static function canDelete(Model $record): bool
    {
        return false;
    }
}
