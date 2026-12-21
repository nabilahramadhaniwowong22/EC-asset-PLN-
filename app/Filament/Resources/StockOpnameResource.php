<?php

namespace App\Filament\Resources;

use App\Filament\Resources\StockOpnameResource\Pages;
use App\Models\ActivityLog;
use App\Models\AssetRecord;
use App\Models\Category;
use App\Models\Location;
use App\Models\Period;
use App\Models\StockOpname;
use App\Models\User;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Forms\Get;
use Filament\Forms\Set;
use Filament\Notifications\Notification;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

class StockOpnameResource extends Resource
{
    protected static ?string $model = StockOpname::class;

    protected static ?string $navigationIcon = 'heroicon-o-clipboard-document-check';

    protected static ?string $navigationGroup = 'Operasional';

    protected static ?string $navigationLabel = 'Stock Opname';

    protected static ?string $modelLabel = 'Stock Opname';

    protected static ?string $pluralModelLabel = 'Stock Opname';

    public static function getEloquentQuery(): Builder
    {
        return parent::getEloquentQuery()
            ->with(['period', 'asset', 'assetRecord.location', 'assetRecord.category', 'inspector', 'validator']);
    }

    public static function form(Form $form): Form
    {
        return $form
            ->schema([
                Forms\Components\Section::make('Target Periode & Aset')
                    ->schema([
                        Forms\Components\Select::make('period_id')
                            ->label('Periode Pendataan')
                            ->options(fn () => Period::query()
                                ->orderByDesc('year')
                                ->get()
                                ->mapWithKeys(fn (Period $p): array => [$p->id => "{$p->year} ({$p->status})"])
                                ->all())
                            ->default(fn () => Period::query()->where('status', 'active')->value('id'))
                            ->required()
                            ->live()
                            ->afterStateUpdated(function (Set $set): void {
                                $set('asset_id', null);
                                $set('asset_record_id', null);
                            }),

                        Forms\Components\Select::make('asset_id')
                            ->label('Aset (Barcode / Deskripsi)')
                            ->searchable()
                            ->preload()
                            ->options(function (Get $get): array {
                                $periodId = (int) ($get('period_id') ?? 0);

                                return AssetRecord::query()
                                    ->with('asset')
                                    ->when($periodId > 0, fn (Builder $q) => $q->where('period_id', $periodId))
                                    ->orderBy('source_row')
                                    ->get()
                                    ->mapWithKeys(function (AssetRecord $record): array {
                                        $barcode = $record->asset?->barcode ?: 'Tanpa Barcode';
                                        $desc = $record->description;

                                        return [$record->asset_id => "[{$barcode}] {$desc}"];
                                    })
                                    ->all();
                            })
                            ->required()
                            ->live()
                            ->afterStateUpdated(function (Get $get, Set $set, ?string $state): void {
                                $periodId = (int) ($get('period_id') ?? 0);
                                $assetId = (int) ($state ?? 0);

                                if ($periodId <= 0 || $assetId <= 0) {
                                    return;
                                }

                                $record = AssetRecord::query()
                                    ->where('period_id', $periodId)
                                    ->where('asset_id', $assetId)
                                    ->first();

                                if (! $record) {
                                    return;
                                }

                                $set('asset_record_id', $record->id);
                                $set('location_id', $record->location_id);
                                $set('location_name', $record->location_name);
                                $set('sub_location', $record->sub_location);
                                $set('category_id', $record->category_id);
                                $set('condition_found', $record->condition);
                                $set('quantity_found', $record->quantity);
                                $set('pic_found', $record->pic);
                                $set('verification_date', $record->verification_date?->format('Y-m-d') ?? now('Asia/Makassar')->format('Y-m-d'));
                            }),

                        Forms\Components\Hidden::make('asset_record_id'),
                    ])
                    ->columns(2),

                Forms\Components\Section::make('Hasil Pemeriksaan Lapangan')
                    ->schema([
                        Forms\Components\Select::make('location_id')
                            ->label('Lokasi Master')
                            ->options(fn () => Location::query()
                                ->where('is_active', true)
                                ->orderBy('code')
                                ->get()
                                ->mapWithKeys(fn (Location $l): array => [$l->id => "{$l->code} - {$l->name}"])
                                ->all())
                            ->searchable(),

                        Forms\Components\TextInput::make('location_name')
                            ->label('Nama Lokasi Aktual')
                            ->maxLength(255),

                        Forms\Components\TextInput::make('sub_location')
                            ->label('Sub-Lokasi / Ruang')
                            ->maxLength(255),

                        Forms\Components\Select::make('category_id')
                            ->label('Kategori Barang')
                            ->options(fn () => Category::query()
                                ->where('is_active', true)
                                ->orderBy('name')
                                ->pluck('name', 'id')
                                ->all())
                            ->searchable(),

                        Forms\Components\TextInput::make('condition_found')
                            ->label('Kondisi Fisik Ditemukan')
                            ->maxLength(100)
                            ->placeholder('Contoh: Baik / Rusak Ringan / Rusak Berat'),

                        Forms\Components\TextInput::make('quantity_found')
                            ->label('Jumlah Fisik Ditemukan')
                            ->numeric()
                            ->minValue(0)
                            ->step('0.001'),

                        Forms\Components\TextInput::make('pic_found')
                            ->label('PIC Aktual')
                            ->maxLength(150),

                        Forms\Components\DatePicker::make('verification_date')
                            ->label('Tanggal Pendataan')
                            ->native(false)
                            ->default(fn () => now('Asia/Makassar')->format('Y-m-d')),

                        Forms\Components\Select::make('approval_status')
                            ->label('Status Pengajuan')
                            ->options([
                                'draft' => 'Draft (Belum Diajukan)',
                                'pending' => 'Diajukan (Menunggu Validasi)',
                                'revision' => 'Perlu Perbaikan',
                                'approved' => 'Disetujui',
                                'rejected' => 'Ditolak',
                            ])
                            ->default('pending')
                            ->disabled(function (?StockOpname $record): bool {
                                /** @var User|null $user */
                                $user = Auth::user();

                                if ($user?->isAdmin()) {
                                    return false;
                                }

                                return $record !== null && in_array($record->approval_status, ['approved', 'rejected'], true);
                            }),

                        Forms\Components\FileUpload::make('photo_path')
                            ->label('Foto Bukti Kondisi Fisik')
                            ->image()
                            ->disk('public')
                            ->directory('stock-opname-photos')
                            ->imageEditor()
                            ->maxSize(5120)
                            ->columnSpanFull(),

                        Forms\Components\Textarea::make('notes')
                            ->label('Catatan Lapangan')
                            ->rows(3)
                            ->columnSpanFull(),
                    ])
                    ->columns(2),
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                Tables\Columns\ImageColumn::make('photo_path')
                    ->label('Foto')
                    ->disk('public')
                    ->square()
                    ->toggleable(isToggledHiddenByDefault: true),

                Tables\Columns\TextColumn::make('period.year')
                    ->label('Periode')
                    ->sortable(),

                Tables\Columns\TextColumn::make('asset.barcode')
                    ->label('Barcode')
                    ->searchable()
                    ->placeholder('Tanpa Barcode'),

                Tables\Columns\TextColumn::make('assetRecord.description')
                    ->label('Deskripsi Aset')
                    ->searchable()
                    ->limit(40),

                Tables\Columns\TextColumn::make('condition_found')
                    ->label('Kondisi')
                    ->placeholder('-'),

                Tables\Columns\TextColumn::make('quantity_found')
                    ->label('Qty')
                    ->placeholder('-'),

                Tables\Columns\TextColumn::make('pic_found')
                    ->label('PIC')
                    ->placeholder('-')
                    ->toggleable(),

                Tables\Columns\TextColumn::make('verification_date')
                    ->label('Tgl Cek')
                    ->date('d M Y')
                    ->placeholder('-')
                    ->sortable(),

                Tables\Columns\TextColumn::make('approval_status')
                    ->label('Status')
                    ->badge()
                    ->color(fn (string $state): string => match ($state) {
                        'approved' => 'success',
                        'pending' => 'warning',
                        'revision' => 'info',
                        'rejected' => 'danger',
                        default => 'gray',
                    })
                    ->formatStateUsing(fn (string $state): string => match ($state) {
                        'draft' => 'Draft',
                        'pending' => 'Menunggu Validasi',
                        'revision' => 'Perlu Perbaikan',
                        'approved' => 'Disetujui',
                        'rejected' => 'Ditolak',
                        default => $state,
                    })
                    ->sortable(),
            ])
            ->defaultSort('id', 'desc')
            ->filters([
                Tables\Filters\SelectFilter::make('period_id')
                    ->label('Periode')
                    ->options(fn () => Period::query()->orderByDesc('year')->pluck('year', 'id')->all()),

                Tables\Filters\SelectFilter::make('approval_status')
                    ->label('Status Validasi')
                    ->options([
                        'draft' => 'Draft',
                        'pending' => 'Menunggu Validasi',
                        'revision' => 'Perlu Perbaikan',
                        'approved' => 'Disetujui',
                        'rejected' => 'Ditolak',
                    ]),
            ])
            ->actions([
                Tables\Actions\EditAction::make()
                    ->visible(function (StockOpname $record): bool {
                        if ($record->period?->status === 'closed') {
                            return false;
                        }

                        /** @var User|null $user */
                        $user = Auth::user();

                        if ($user?->isAdmin()) {
                            return true;
                        }

                        return ! in_array($record->approval_status, ['approved', 'rejected'], true);
                    }),

                Tables\Actions\Action::make('submitForValidation')
                    ->label('Ajukan Validasi')
                    ->icon('heroicon-o-paper-airplane')
                    ->color('warning')
                    ->requiresConfirmation()
                    ->visible(fn (StockOpname $record): bool => $record->period?->status === 'active'
                        && in_array($record->approval_status, ['draft', 'revision'], true))
                    ->action(function (StockOpname $record): void {
                        DB::transaction(function () use ($record): void {
                            $oldStatus = $record->approval_status;

                            $record->update([
                                'approval_status' => 'pending',
                                'inspector_id' => $record->inspector_id ?? Auth::id(),
                                'verification_date' => $record->verification_date ?? now('Asia/Makassar')->toDateString(),
                            ]);

                            ActivityLog::create([
                                'user_id' => Auth::id(),
                                'subject_type' => 'stock_opname',
                                'subject_id' => $record->id,
                                'action' => 'submit_stock_opname',
                                'old_value' => ['approval_status' => $oldStatus],
                                'new_value' => ['approval_status' => 'pending'],
                            ]);
                        });

                        Notification::make()
                            ->title('Hasil stock opname diajukan untuk divalidasi.')
                            ->success()
                            ->send();
                    }),

                Tables\Actions\Action::make('approveOpname')
                    ->label('Setujui')
                    ->icon('heroicon-o-check-circle')
                    ->color('success')
                    ->requiresConfirmation()
                    ->visible(function (StockOpname $record): bool {
                        /** @var User|null $user */
                        $user = Auth::user();

                        return ($user?->isAdmin() ?? false)
                            && $record->period?->status === 'active'
                            && $record->approval_status !== 'approved';
                    })
                    ->action(function (StockOpname $record): void {
                        DB::transaction(function () use ($record): void {
                            $oldStatus = $record->approval_status;
                            $now = now();

                            $record->update([
                                'approval_status' => 'approved',
                                'validated_by' => Auth::id(),
                                'validated_at' => $now,
                            ]);

                            if ($record->asset && $record->asset->registration_status === 'pending') {
                                $record->asset->update([
                                    'registration_status' => 'registered',
                                    'registered_at' => $record->asset->registered_at ?? $now,
                                ]);
                            }

                            ActivityLog::create([
                                'user_id' => Auth::id(),
                                'subject_type' => 'stock_opname',
                                'subject_id' => $record->id,
                                'action' => 'approve_stock_opname',
                                'old_value' => ['approval_status' => $oldStatus],
                                'new_value' => [
                                    'approval_status' => 'approved',
                                    'validated_by' => Auth::id(),
                                    'validated_at' => $now->toIso8601String(),
                                ],
                            ]);
                        });

                        Notification::make()
                            ->title('Stock opname disetujui.')
                            ->success()
                            ->send();
                    }),

                Tables\Actions\Action::make('requestRevisionOpname')
                    ->label('Revisi')
                    ->icon('heroicon-o-arrow-uturn-left')
                    ->color('info')
                    ->form([
                        Forms\Components\Textarea::make('validation_notes')
                            ->label('Catatan Perbaikan')
                            ->required()
                            ->rows(3),
                    ])
                    ->visible(function (StockOpname $record): bool {
                        /** @var User|null $user */
                        $user = Auth::user();

                        return ($user?->isAdmin() ?? false)
                            && $record->period?->status === 'active'
                            && $record->approval_status === 'pending';
                    })
                    ->action(function (StockOpname $record, array $data): void {
                        DB::transaction(function () use ($record, $data): void {
                            $oldStatus = $record->approval_status;
                            $now = now();
                            $notes = trim((string) $data['validation_notes']);

                            $record->update([
                                'approval_status' => 'revision',
                                'notes' => $notes,
                                'validated_by' => Auth::id(),
                                'validated_at' => $now,
                            ]);

                            ActivityLog::create([
                                'user_id' => Auth::id(),
                                'subject_type' => 'stock_opname',
                                'subject_id' => $record->id,
                                'action' => 'revise_stock_opname',
                                'old_value' => ['approval_status' => $oldStatus],
                                'new_value' => [
                                    'approval_status' => 'revision',
                                    'notes' => $notes,
                                    'validated_by' => Auth::id(),
                                    'validated_at' => $now->toIso8601String(),
                                ],
                            ]);
                        });

                        Notification::make()
                            ->title('Pengajuan dikembalikan untuk revisi.')
                            ->success()
                            ->send();
                    }),

                Tables\Actions\Action::make('rejectOpname')
                    ->label('Tolak')
                    ->icon('heroicon-o-x-circle')
                    ->color('danger')
                    ->requiresConfirmation()
                    ->visible(function (StockOpname $record): bool {
                        /** @var User|null $user */
                        $user = Auth::user();

                        return ($user?->isAdmin() ?? false)
                            && $record->period?->status === 'active'
                            && $record->approval_status !== 'rejected';
                    })
                    ->action(function (StockOpname $record): void {
                        DB::transaction(function () use ($record): void {
                            $oldStatus = $record->approval_status;
                            $now = now();

                            $record->update([
                                'approval_status' => 'rejected',
                                'validated_by' => Auth::id(),
                                'validated_at' => $now,
                            ]);

                            ActivityLog::create([
                                'user_id' => Auth::id(),
                                'subject_type' => 'stock_opname',
                                'subject_id' => $record->id,
                                'action' => 'reject_stock_opname',
                                'old_value' => ['approval_status' => $oldStatus],
                                'new_value' => [
                                    'approval_status' => 'rejected',
                                    'validated_by' => Auth::id(),
                                    'validated_at' => $now->toIso8601String(),
                                ],
                            ]);
                        });

                        Notification::make()
                            ->title('Pengajuan stock opname ditolak.')
                            ->success()
                            ->send();
                    }),
            ])
            ->bulkActions([]);
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListStockOpnames::route('/'),
            'create' => Pages\CreateStockOpname::route('/create'),
            'edit' => Pages\EditStockOpname::route('/{record}/edit'),
        ];
    }
}
