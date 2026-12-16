<?php

namespace App\Filament\Resources;

use App\Filament\Resources\LocationResource\Pages;
use App\Models\ActivityLog;
use App\Models\Location;
use App\Models\User;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Notifications\Notification;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;
use Illuminate\Support\Facades\Auth;

class LocationResource extends Resource
{
    protected static ?string $model = Location::class;

    protected static ?string $navigationIcon = 'heroicon-o-map-pin';

    protected static ?string $navigationGroup = 'Master Data';

    protected static ?string $navigationLabel = 'Lokasi Aset';

    protected static ?string $modelLabel = 'Lokasi';

    protected static ?string $pluralModelLabel = 'Lokasi Aset';

    public static function form(Form $form): Form
    {
        return $form
            ->schema([
                Forms\Components\TextInput::make('code')
                    ->label('Kode Lokasi')
                    ->required()
                    ->maxLength(50)
                    ->unique(ignoreRecord: true)
                    ->dehydrateStateUsing(fn (string $state): string => trim($state)),

                Forms\Components\TextInput::make('name')
                    ->label('Nama Lokasi / Ruangan (Master)')
                    ->required()
                    ->maxLength(255)
                    ->dehydrateStateUsing(fn (string $state): string => trim($state)),

                Forms\Components\Toggle::make('is_active')
                    ->label('Status Aktif')
                    ->default(true)
                    ->disabled(function (?Location $record): bool {
                        if (! $record) {
                            return false;
                        }

                        /** @var User|null $currentUser */
                        $currentUser = Auth::user();

                        return ! ($currentUser?->can('deactivate', $record) ?? false);
                    })
                    ->helperText('Lokasi yang masih digunakan aset aktif pada periode berjalan tidak dapat dinonaktifkan.'),
            ])
            ->columns(2);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                Tables\Columns\TextColumn::make('code')
                    ->label('Kode Lokasi')
                    ->searchable()
                    ->sortable(),

                Tables\Columns\TextColumn::make('name')
                    ->label('Nama Lokasi Master')
                    ->searchable()
                    ->sortable(),

                Tables\Columns\IconColumn::make('is_active')
                    ->label('Aktif')
                    ->boolean()
                    ->sortable(),
            ])
            ->filters([
                Tables\Filters\TernaryFilter::make('is_active')
                    ->label('Status Aktif'),
            ])
            ->actions([
                Tables\Actions\EditAction::make(),
                Tables\Actions\Action::make('toggleActive')
                    ->label(fn (Location $record): string => $record->is_active ? 'Nonaktifkan' : 'Aktifkan')
                    ->icon(fn (Location $record): string => $record->is_active ? 'heroicon-o-no-symbol' : 'heroicon-o-check-circle')
                    ->color(fn (Location $record): string => $record->is_active ? 'danger' : 'success')
                    ->requiresConfirmation()
                    ->visible(function (Location $record): bool {
                        /** @var User|null $currentUser */
                        $currentUser = Auth::user();

                        return $currentUser?->can('deactivate', $record) ?? false;
                    })
                    ->action(function (Location $record): void {
                        $old = ['is_active' => $record->is_active];
                        $record->update(['is_active' => ! $record->is_active]);

                        ActivityLog::create([
                            'user_id' => Auth::id(),
                            'subject_type' => 'location',
                            'subject_id' => $record->id,
                            'action' => $record->is_active ? 'activate_location' : 'deactivate_location',
                            'old_value' => $old,
                            'new_value' => ['is_active' => $record->is_active],
                        ]);

                        Notification::make()
                            ->title('Status lokasi diperbarui.')
                            ->success()
                            ->send();
                    }),
            ])
            ->bulkActions([]);
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListLocations::route('/'),
            'create' => Pages\CreateLocation::route('/create'),
            'edit' => Pages\EditLocation::route('/{record}/edit'),
        ];
    }
}
