<?php

namespace App\Filament\Resources;

use App\Filament\Resources\AssetResource\Pages;
use App\Models\ActivityLog;
use App\Models\Asset;
use App\Models\AssetRecord;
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
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

class AssetResource extends Resource
{
    protected static ?string $model = Asset::class;

    protected static ?string $navigationIcon = 'heroicon-o-cube';

    protected static ?string $navigationGroup = 'Operasional';

    protected static ?string $navigationLabel = 'Data Aset';

    protected static ?string $modelLabel = 'Aset';

    protected static ?string $pluralModelLabel = 'Data Aset';

    public static function getEloquentQuery(): Builder
    {
        return parent::getEloquentQuery()
            ->with(['records.period', 'records.location', 'records.category']);
    }

    public static function form(Form $form): Form
    {
        return $form
            ->schema([
                Forms\Components\Section::make('Identitas Utama Aset')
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
                Tables\Actions\EditAction::make(),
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
                    ->visible(function (Asset $record): bool {
                        /** @var User|null $user */
                        $user = Auth::user();

                        return ($user?->isAdmin() ?? false)
                            && $record->registration_status === 'pending';
                    })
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
            ->bulkActions([]);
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
