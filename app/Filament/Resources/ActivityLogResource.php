<?php

namespace App\Filament\Resources;

use App\Filament\Resources\ActivityLogResource\Pages;
use App\Models\ActivityLog;
use App\Models\User;
use Filament\Forms\Form;
use Filament\Infolists;
use Filament\Infolists\Infolist;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Auth;

class ActivityLogResource extends Resource
{
    protected static ?string $model = ActivityLog::class;

    protected static ?string $navigationIcon = 'heroicon-o-clock';

    protected static ?string $navigationGroup = 'Administrasi';

    protected static ?string $navigationLabel = 'Audit Log';

    protected static ?string $modelLabel = 'Audit Log';

    protected static ?string $pluralModelLabel = 'Audit Log';

    public static function canAccess(): bool
    {
        /** @var User|null $user */
        $user = Auth::user();

        return $user?->isAdmin() ?? false;
    }

    public static function canCreate(): bool
    {
        return false;
    }

    public static function canEdit(Model $record): bool
    {
        return false;
    }

    public static function canDelete(Model $record): bool
    {
        return false;
    }

    public static function getEloquentQuery(): Builder
    {
        return parent::getEloquentQuery()->with(['user']);
    }

    public static function form(Form $form): Form
    {
        return $form->schema([]);
    }

    public static function infolist(Infolist $infolist): Infolist
    {
        return $infolist
            ->schema([
                Infolists\Components\Section::make('Informasi Aktivitas')
                    ->schema([
                        Infolists\Components\TextEntry::make('id')->label('ID Log'),
                        Infolists\Components\TextEntry::make('created_at')
                            ->label('Waktu Kejadian')
                            ->dateTime('d M Y H:i:s', 'Asia/Makassar'),
                        Infolists\Components\TextEntry::make('user.name')
                            ->label('Pengguna')
                            ->placeholder('Sistem'),
                        Infolists\Components\TextEntry::make('action')
                            ->label('Aksi')
                            ->badge(),
                        Infolists\Components\TextEntry::make('subject_type')
                            ->label('Tipe Subjek')
                            ->placeholder('-'),
                        Infolists\Components\TextEntry::make('subject_id')
                            ->label('ID Subjek')
                            ->placeholder('-'),
                    ])
                    ->columns(3),

                Infolists\Components\Section::make('Detail Perubahan Data (JSON)')
                    ->schema([
                        Infolists\Components\TextEntry::make('old_value')
                            ->label('Nilai Sebelumnya')
                            ->formatStateUsing(fn (mixed $state): string => filled($state)
                                ? json_encode($state, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE)
                                : '-'),

                        Infolists\Components\TextEntry::make('new_value')
                            ->label('Nilai Sesudahnya')
                            ->formatStateUsing(fn (mixed $state): string => filled($state)
                                ? json_encode($state, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE)
                                : '-'),
                    ])
                    ->columns(2),
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                Tables\Columns\TextColumn::make('id')
                    ->label('ID')
                    ->sortable(),

                Tables\Columns\TextColumn::make('created_at')
                    ->label('Waktu')
                    ->dateTime('d M Y H:i', 'Asia/Makassar')
                    ->sortable(),

                Tables\Columns\TextColumn::make('user.name')
                    ->label('Pengguna')
                    ->searchable()
                    ->placeholder('Sistem'),

                Tables\Columns\TextColumn::make('action')
                    ->label('Aksi')
                    ->badge()
                    ->searchable()
                    ->sortable(),

                Tables\Columns\TextColumn::make('subject_type')
                    ->label('Subjek')
                    ->searchable()
                    ->placeholder('-'),

                Tables\Columns\TextColumn::make('subject_id')
                    ->label('ID Subjek')
                    ->placeholder('-'),
            ])
            ->defaultSort('id', 'desc')
            ->filters([
                Tables\Filters\SelectFilter::make('action')
                    ->label('Jenis Aksi')
                    ->options([
                        'import_excel' => 'Import Excel',
                        'create_stock_opname' => 'Buat Stock Opname',
                        'update_stock_opname' => 'Ubah Stock Opname',
                        'submit_stock_opname' => 'Ajukan Validasi Opname',
                        'approve_stock_opname' => 'Setujui Opname',
                        'revise_stock_opname' => 'Revisi Opname',
                        'reject_stock_opname' => 'Tolak Opname',
                        'create_additional_asset' => 'Input Barang Tambahan',
                        'confirm_asset_registration' => 'Sahkan Aset',
                        'archive_asset' => 'Arsipkan Aset',
                    ]),
            ])
            ->actions([
                Tables\Actions\ViewAction::make(),
            ])
            ->bulkActions([]);
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListActivityLogs::route('/'),
            'view' => Pages\ViewActivityLog::route('/{record}'),
        ];
    }
}
