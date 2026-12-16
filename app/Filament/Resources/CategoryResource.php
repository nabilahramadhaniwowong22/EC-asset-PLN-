<?php

namespace App\Filament\Resources;

use App\Filament\Resources\CategoryResource\Pages;
use App\Models\ActivityLog;
use App\Models\Category;
use App\Models\User;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Notifications\Notification;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;
use Illuminate\Support\Facades\Auth;

class CategoryResource extends Resource
{
    protected static ?string $model = Category::class;

    protected static ?string $navigationIcon = 'heroicon-o-tag';

    protected static ?string $navigationGroup = 'Master Data';

    protected static ?string $navigationLabel = 'Kategori Barang';

    protected static ?string $modelLabel = 'Kategori';

    protected static ?string $pluralModelLabel = 'Kategori Barang';

    public static function form(Form $form): Form
    {
        return $form
            ->schema([
                Forms\Components\TextInput::make('name')
                    ->label('Nama Kategori')
                    ->required()
                    ->maxLength(100)
                    ->unique(ignoreRecord: true)
                    ->dehydrateStateUsing(fn (string $state): string => trim($state)),

                Forms\Components\Textarea::make('description')
                    ->label('Deskripsi')
                    ->rows(3)
                    ->columnSpanFull(),

                Forms\Components\Toggle::make('is_active')
                    ->label('Status Aktif')
                    ->default(true)
                    ->disabled(function (?Category $record): bool {
                        if (! $record) {
                            return false;
                        }

                        /** @var User|null $currentUser */
                        $currentUser = Auth::user();

                        return ! ($currentUser?->can('deactivate', $record) ?? false);
                    })
                    ->helperText('Kategori yang masih digunakan aset aktif pada periode berjalan tidak dapat dinonaktifkan.'),
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                Tables\Columns\TextColumn::make('name')
                    ->label('Nama Kategori')
                    ->searchable()
                    ->sortable(),

                Tables\Columns\TextColumn::make('description')
                    ->label('Deskripsi')
                    ->limit(50)
                    ->toggleable(),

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
                    ->label(fn (Category $record): string => $record->is_active ? 'Nonaktifkan' : 'Aktifkan')
                    ->icon(fn (Category $record): string => $record->is_active ? 'heroicon-o-no-symbol' : 'heroicon-o-check-circle')
                    ->color(fn (Category $record): string => $record->is_active ? 'danger' : 'success')
                    ->requiresConfirmation()
                    ->visible(function (Category $record): bool {
                        /** @var User|null $currentUser */
                        $currentUser = Auth::user();

                        return $currentUser?->can('deactivate', $record) ?? false;
                    })
                    ->action(function (Category $record): void {
                        $old = ['is_active' => $record->is_active];
                        $record->update(['is_active' => ! $record->is_active]);

                        ActivityLog::create([
                            'user_id' => Auth::id(),
                            'subject_type' => 'category',
                            'subject_id' => $record->id,
                            'action' => $record->is_active ? 'activate_category' : 'deactivate_category',
                            'old_value' => $old,
                            'new_value' => ['is_active' => $record->is_active],
                        ]);

                        Notification::make()
                            ->title('Status kategori diperbarui.')
                            ->success()
                            ->send();
                    }),
            ])
            ->bulkActions([]);
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListCategories::route('/'),
            'create' => Pages\CreateCategory::route('/create'),
            'edit' => Pages\EditCategory::route('/{record}/edit'),
        ];
    }
}
