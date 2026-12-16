<?php

namespace App\Filament\Resources;

use App\Filament\Resources\PeriodResource\Pages;
use App\Models\ActivityLog;
use App\Models\Period;
use App\Models\User;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Notifications\Notification;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

class PeriodResource extends Resource
{
    protected static ?string $model = Period::class;

    protected static ?string $navigationIcon = 'heroicon-o-calendar-days';

    protected static ?string $navigationGroup = 'Master Data';

    protected static ?string $navigationLabel = 'Periode Pendataan';

    protected static ?string $modelLabel = 'Periode';

    protected static ?string $pluralModelLabel = 'Periode Pendataan';

    public static function form(Form $form): Form
    {
        return $form
            ->schema([
                Forms\Components\TextInput::make('year')
                    ->label('Tahun Pendataan')
                    ->numeric()
                    ->required()
                    ->minValue(2000)
                    ->maxValue(2100)
                    ->unique(ignoreRecord: true),

                Forms\Components\Select::make('status')
                    ->label('Status Awal')
                    ->options([
                        'draft' => 'Draft',
                        'reference' => 'Referensi Historis',
                    ])
                    ->default('draft')
                    ->required()
                    ->disabledOn('edit')
                    ->helperText('Aktivasi dan penutupan periode dilakukan melalui tombol aksi pada tabel periode.'),

                Forms\Components\DatePicker::make('start_date')
                    ->label('Tanggal Mulai')
                    ->native(false),

                Forms\Components\DatePicker::make('end_date')
                    ->label('Tanggal Selesai')
                    ->native(false)
                    ->afterOrEqual('start_date'),
            ])
            ->columns(2);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                Tables\Columns\TextColumn::make('year')
                    ->label('Tahun')
                    ->sortable()
                    ->searchable(),

                Tables\Columns\TextColumn::make('start_date')
                    ->label('Tanggal Mulai')
                    ->date('d M Y')
                    ->placeholder('-'),

                Tables\Columns\TextColumn::make('end_date')
                    ->label('Tanggal Selesai')
                    ->date('d M Y')
                    ->placeholder('-'),

                Tables\Columns\TextColumn::make('status')
                    ->label('Status')
                    ->badge()
                    ->color(fn (string $state): string => match ($state) {
                        'active' => 'success',
                        'reference' => 'info',
                        'draft' => 'warning',
                        'closed' => 'gray',
                        default => 'gray',
                    })
                    ->formatStateUsing(fn (string $state): string => match ($state) {
                        'active' => 'Aktif',
                        'reference' => 'Referensi',
                        'draft' => 'Draft',
                        'closed' => 'Ditutup',
                        default => $state,
                    }),
            ])
            ->defaultSort('year', 'desc')
            ->actions([
                Tables\Actions\EditAction::make(),

                Tables\Actions\Action::make('activate')
                    ->label('Aktifkan Periode')
                    ->icon('heroicon-o-play')
                    ->color('success')
                    ->requiresConfirmation()
                    ->visible(function (Period $record): bool {
                        /** @var User|null $currentUser */
                        $currentUser = Auth::user();

                        return in_array($record->status, ['draft', 'closed'], true)
                            && ($currentUser?->can('activate', $record) ?? false);
                    })
                    ->action(function (Period $record): void {
                        $activated = DB::transaction(function () use ($record): bool {
                            $hasOtherActive = Period::query()
                                ->where('status', 'active')
                                ->where('id', '!=', $record->id)
                                ->lockForUpdate()
                                ->exists();

                            if ($hasOtherActive) {
                                return false;
                            }

                            $target = Period::query()->whereKey($record->id)->lockForUpdate()->firstOrFail();
                            $oldStatus = $target->status;
                            $target->update(['status' => 'active']);

                            ActivityLog::create([
                                'user_id' => Auth::id(),
                                'subject_type' => 'period',
                                'subject_id' => $target->id,
                                'action' => 'activate_period',
                                'old_value' => ['status' => $oldStatus],
                                'new_value' => ['status' => 'active'],
                            ]);

                            return true;
                        });

                        if (! $activated) {
                            Notification::make()
                                ->title('Aktivasi ditolak')
                                ->body('Masih ada periode lain yang berstatus Aktif. Tutup periode aktif tersebut terlebih dahulu.')
                                ->danger()
                                ->send();

                            return;
                        }

                        Notification::make()
                            ->title("Periode {$record->year} berhasil diaktifkan.")
                            ->success()
                            ->send();
                    }),

                Tables\Actions\Action::make('close')
                    ->label('Tutup Periode')
                    ->icon('heroicon-o-lock-closed')
                    ->color('danger')
                    ->requiresConfirmation()
                    ->visible(function (Period $record): bool {
                        /** @var User|null $currentUser */
                        $currentUser = Auth::user();

                        return $record->status === 'active'
                            && ($currentUser?->can('close', $record) ?? false);
                    })
                    ->action(function (Period $record): void {
                        $closed = DB::transaction(function () use ($record): bool {
                            $target = Period::query()->whereKey($record->id)->lockForUpdate()->firstOrFail();

                            $hasPending = $target->stockOpnames()
                                ->whereIn('approval_status', ['pending', 'revision'])
                                ->exists();

                            if ($hasPending) {
                                return false;
                            }

                            $target->update(['status' => 'closed']);

                            ActivityLog::create([
                                'user_id' => Auth::id(),
                                'subject_type' => 'period',
                                'subject_id' => $target->id,
                                'action' => 'close_period',
                                'old_value' => ['status' => 'active'],
                                'new_value' => ['status' => 'closed'],
                            ]);

                            return true;
                        });

                        if (! $closed) {
                            Notification::make()
                                ->title('Penutupan periode ditolak')
                                ->body('Masih terdapat hasil stock opname yang berstatus Menunggu Validasi atau Perlu Perbaikan.')
                                ->danger()
                                ->send();

                            return;
                        }

                        Notification::make()
                            ->title("Periode {$record->year} berhasil ditutup.")
                            ->success()
                            ->send();
                    }),
            ])
            ->bulkActions([]);
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListPeriods::route('/'),
            'create' => Pages\CreatePeriod::route('/create'),
            'edit' => Pages\EditPeriod::route('/{record}/edit'),
        ];
    }
}
