<?php

namespace App\Filament\Resources;

use App\Filament\Resources\AssetMovementResource\Pages;
use App\Models\AssetMovement;
use App\Models\Period;
use Filament\Forms\Form;
use Filament\Infolists;
use Filament\Infolists\Infolist;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

class AssetMovementResource extends Resource
{
    protected static ?string $model = AssetMovement::class;

    protected static ?string $navigationIcon = 'heroicon-o-arrows-right-left';

    protected static ?string $navigationGroup = 'Operasional';

    protected static ?string $navigationLabel = 'Riwayat & Perpindahan';

    protected static ?string $modelLabel = 'Perpindahan Aset';

    protected static ?string $pluralModelLabel = 'Riwayat & Perpindahan Aset';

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
        return parent::getEloquentQuery()
            ->with(['asset.records.period', 'period', 'fromLocation', 'toLocation', 'creator']);
    }

    public static function form(Form $form): Form
    {
        return $form->schema([]);
    }

    public static function infolist(Infolist $infolist): Infolist
    {
        return $infolist
            ->schema([
                Infolists\Components\Section::make('Detail Perpindahan & Riwayat Aset')
                    ->schema([
                        Infolists\Components\TextEntry::make('id')->label('ID Riwayat'),
                        Infolists\Components\TextEntry::make('period.year')->label('Periode')->placeholder('-'),
                        Infolists\Components\TextEntry::make('asset.barcode')->label('Barcode Aset')->placeholder('Tanpa Barcode'),
                        Infolists\Components\TextEntry::make('moved_at')
                            ->label('Waktu Pencatatan')
                            ->dateTime('d M Y H:i', 'Asia/Makassar')
                            ->placeholder('-'),
                        Infolists\Components\TextEntry::make('fromLocation.code')
                            ->label('Kode Lokasi Asal')
                            ->placeholder('-'),
                        Infolists\Components\TextEntry::make('toLocation.code')
                            ->label('Kode Lokasi Tujuan')
                            ->placeholder('-'),
                        Infolists\Components\TextEntry::make('from_condition')
                            ->label('Kondisi Awal')
                            ->placeholder('-'),
                        Infolists\Components\TextEntry::make('to_condition')
                            ->label('Kondisi Terbaru')
                            ->placeholder('-'),
                        Infolists\Components\TextEntry::make('from_pic')
                            ->label('PIC Awal')
                            ->placeholder('-'),
                        Infolists\Components\TextEntry::make('to_pic')
                            ->label('PIC Terbaru')
                            ->placeholder('-'),
                        Infolists\Components\TextEntry::make('creator.name')
                            ->label('Dicatat Oleh')
                            ->placeholder('Sistem'),
                        Infolists\Components\TextEntry::make('notes')
                            ->label('Catatan')
                            ->placeholder('-')
                            ->columnSpanFull(),
                    ])
                    ->columns(3),
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                Tables\Columns\TextColumn::make('id')
                    ->label('ID')
                    ->sortable(),

                Tables\Columns\TextColumn::make('period.year')
                    ->label('Periode')
                    ->sortable()
                    ->placeholder('-'),

                Tables\Columns\TextColumn::make('asset.barcode')
                    ->label('Barcode')
                    ->searchable()
                    ->placeholder('Tanpa Barcode'),

                Tables\Columns\TextColumn::make('fromLocation.code')
                    ->label('Lokasi Asal')
                    ->placeholder('-'),

                Tables\Columns\TextColumn::make('toLocation.code')
                    ->label('Lokasi Tujuan')
                    ->placeholder('-'),

                Tables\Columns\TextColumn::make('to_condition')
                    ->label('Kondisi')
                    ->placeholder('-'),

                Tables\Columns\TextColumn::make('to_pic')
                    ->label('PIC')
                    ->placeholder('-')
                    ->toggleable(),

                Tables\Columns\TextColumn::make('moved_at')
                    ->label('Tanggal')
                    ->dateTime('d M Y H:i', 'Asia/Makassar')
                    ->sortable(),
            ])
            ->defaultSort('id', 'desc')
            ->filters([
                Tables\Filters\SelectFilter::make('period_id')
                    ->label('Periode')
                    ->options(fn () => Period::query()->orderByDesc('year')->pluck('year', 'id')->all()),
            ])
            ->actions([
                Tables\Actions\ViewAction::make(),
            ])
            ->bulkActions([]);
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListAssetMovements::route('/'),
            'view' => Pages\ViewAssetMovement::route('/{record}'),
        ];
    }
}
