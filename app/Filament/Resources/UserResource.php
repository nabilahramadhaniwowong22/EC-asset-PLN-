<?php

namespace App\Filament\Resources;

use App\Filament\Resources\UserResource\Pages;
use App\Filament\Support\UnitScope;
use App\Models\ActivityLog;
use App\Models\User;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Forms\Get;
use Filament\Notifications\Notification;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Auth;

class UserResource extends Resource
{
    protected static ?string $model = User::class;

    protected static ?string $navigationIcon = 'heroicon-o-users';

    protected static ?string $navigationGroup = 'Administrasi';

    protected static ?string $navigationLabel = 'Manajemen Pengguna';

    protected static ?string $modelLabel = 'Pengguna';

    protected static ?string $pluralModelLabel = 'Pengguna';

    private static function isScopedUnitAdmin(): bool
    {
        return UnitScope::scopedLocationId() !== null;
    }

    public static function getEloquentQuery(): Builder
    {
        $query = parent::getEloquentQuery()->with(['location']);
        $scopedLocationId = UnitScope::scopedLocationId();

        if ($scopedLocationId !== null) {
            $query->where('location_id', $scopedLocationId);
        }

        return $query;
    }

    public static function form(Form $form): Form
    {
        $scopedLocationId = UnitScope::scopedLocationId();

        return $form
            ->schema([
                Forms\Components\Section::make('Informasi Akun')
                    ->schema([
                        Forms\Components\TextInput::make('name')
                            ->label('Nama Lengkap')
                            ->required()
                            ->maxLength(150),

                        Forms\Components\TextInput::make('email')
                            ->label('Email Login')
                            ->email()
                            ->required()
                            ->maxLength(255)
                            ->unique(ignoreRecord: true)
                            ->dehydrateStateUsing(fn (string $state): string => strtolower(trim($state))),

                        Forms\Components\Select::make('role')
                            ->label('Hak Akses (Role)')
                            ->options(function () use ($scopedLocationId): array {
                                if ($scopedLocationId !== null) {
                                    return [
                                        'petugas' => 'Petugas Aset',
                                    ];
                                }

                                return [
                                    'admin' => 'Admin Pusat',
                                    'unit_admin' => 'Admin Unit',
                                    'petugas' => 'Petugas Aset',
                                ];
                            })
                            ->default($scopedLocationId !== null ? 'petugas' : 'petugas')
                            ->disabled($scopedLocationId !== null)
                            ->dehydrated(true)
                            ->live()
                            ->required(),

                        Forms\Components\Select::make('location_id')
                            ->label('Unit / Lokasi Kerja')
                            ->options(fn (): array => UnitScope::locationOptions(
                                includeCode: true,
                                onlyScopedUnit: $scopedLocationId !== null
                            ))
                            ->default(fn (): ?int => UnitScope::defaultLocationId())
                            ->disabled($scopedLocationId !== null)
                            ->dehydrated(true)
                            ->searchable()
                            ->preload()
                            ->required(fn (Get $get): bool => $scopedLocationId !== null
                                || in_array($get('role'), ['unit_admin', 'admin_unit'], true))
                            ->helperText($scopedLocationId !== null
                                ? 'Terkunci otomatis ke unit kerja Admin Unit Anda.'
                                : 'Wajib diisi untuk Admin Unit; opsional untuk Admin Pusat/Petugas.'),

                        Forms\Components\TextInput::make('password')
                            ->label('Kata Sandi')
                            ->password()
                            ->revealable()
                            ->required(fn (string $operation): bool => $operation === 'create')
                            ->dehydrated(fn (?string $state): bool => filled($state))
                            ->minLength(8)
                            ->maxLength(255),

                        Forms\Components\Toggle::make('is_active')
                            ->label('Akun Aktif')
                            ->default(true)
                            ->disabled(function (?User $record): bool {
                                if (! $record) {
                                    return false;
                                }

                                /** @var User|null $currentUser */
                                $currentUser = Auth::user();

                                return ! ($currentUser?->can('deactivate', $record) ?? false);
                            })
                            ->helperText('Satu-satunya Admin aktif tidak dapat dinonaktifkan.'),
                    ])
                    ->columns(2),
            ]);
    }

    public static function table(Table $table): Table
    {
        $isUnitAdmin = self::isScopedUnitAdmin();

        return $table
            ->columns([
                Tables\Columns\TextColumn::make('name')
                    ->label('Nama')
                    ->searchable()
                    ->sortable(),

                Tables\Columns\TextColumn::make('email')
                    ->label('Email')
                    ->searchable()
                    ->sortable(),

                Tables\Columns\TextColumn::make('role')
                    ->label('Role')
                    ->badge()
                    ->color(fn (string $state): string => match ($state) {
                        'admin' => 'warning',
                        'unit_admin', 'admin_unit' => 'primary',
                        'petugas' => 'info',
                        default => 'gray',
                    })
                    ->formatStateUsing(fn (string $state): string => match ($state) {
                        'admin' => 'Admin Pusat',
                        'unit_admin', 'admin_unit' => 'Admin Unit',
                        'petugas' => 'Petugas Aset',
                        default => $state,
                    }),

                Tables\Columns\TextColumn::make('location.code')
                    ->label('Unit / Lokasi')
                    ->formatStateUsing(fn (?string $state, User $record): string => $record->location
                        ? "{$record->location->code} - {$record->location->name}"
                        : '-')
                    ->searchable()
                    ->sortable(),

                Tables\Columns\IconColumn::make('is_active')
                    ->label('Status Aktif')
                    ->boolean()
                    ->sortable(),

                Tables\Columns\TextColumn::make('created_at')
                    ->label('Dibuat')
                    ->dateTime('d M Y H:i', 'Asia/Makassar')
                    ->sortable(),
            ])
            ->filters([
                Tables\Filters\SelectFilter::make('role')
                    ->options(function () use ($isUnitAdmin): array {
                        if ($isUnitAdmin) {
                            return [
                                'petugas' => 'Petugas Aset',
                            ];
                        }

                        return [
                            'admin' => 'Admin Pusat',
                            'unit_admin' => 'Admin Unit',
                            'petugas' => 'Petugas Aset',
                        ];
                    }),
                Tables\Filters\SelectFilter::make('location_id')
                    ->label('Unit / Lokasi')
                    ->options(fn (): array => UnitScope::locationOptions(
                        includeCode: true,
                        onlyScopedUnit: $isUnitAdmin
                    ))
                    ->hidden($isUnitAdmin),
                Tables\Filters\TernaryFilter::make('is_active')
                    ->label('Status Aktif'),
            ])
            ->actions([
                Tables\Actions\EditAction::make(),
                Tables\Actions\Action::make('toggleActive')
                    ->label(fn (User $record): string => $record->is_active ? 'Nonaktifkan' : 'Aktifkan')
                    ->icon(fn (User $record): string => $record->is_active ? 'heroicon-o-no-symbol' : 'heroicon-o-check-circle')
                    ->color(fn (User $record): string => $record->is_active ? 'danger' : 'success')
                    ->requiresConfirmation()
                    ->visible(function (User $record): bool {
                        /** @var User|null $currentUser */
                        $currentUser = Auth::user();

                        return $currentUser?->can('deactivate', $record) ?? false;
                    })
                    ->action(function (User $record): void {
                        $old = ['is_active' => $record->is_active];
                        $record->update(['is_active' => ! $record->is_active]);

                        ActivityLog::create([
                            'user_id' => Auth::id(),
                            'subject_type' => 'user',
                            'subject_id' => $record->id,
                            'action' => $record->is_active ? 'activate_user' : 'deactivate_user',
                            'old_value' => $old,
                            'new_value' => ['is_active' => $record->is_active],
                        ]);

                        Notification::make()
                            ->title('Status akun berhasil diperbarui.')
                            ->success()
                            ->send();
                    }),
            ])
            ->bulkActions([]);
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListUsers::route('/'),
            'create' => Pages\CreateUser::route('/create'),
            'edit' => Pages\EditUser::route('/{record}/edit'),
        ];
    }
}
