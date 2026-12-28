<?php

namespace App\Filament\Pages;

use App\Models\ActivityLog;
use App\Models\Asset;
use App\Models\AssetRecord;
use App\Models\Category;
use App\Models\Location;
use App\Models\Period;
use App\Models\User;
use Filament\Forms;
use Filament\Forms\Concerns\InteractsWithForms;
use Filament\Forms\Contracts\HasForms;
use Filament\Forms\Form;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use RuntimeException;

class TambahBarangTambahan extends Page implements HasForms
{
    use InteractsWithForms;

    protected static ?string $navigationIcon = 'heroicon-o-plus-circle';

    protected static ?string $navigationGroup = 'Operasional';

    protected static ?string $navigationLabel = 'Input Barang Tambahan';

    protected static ?string $title = 'Input Barang Tambahan & Barcode';

    protected static string $view = 'filament.pages.tambah-barang-tambahan';

    protected static bool $shouldRegisterNavigation = false;

    public ?array $data = [];

    public static function shouldRegisterNavigation(): bool
    {
        return false;
    }

    public function mount(): void
    {
        $activePeriodId = Period::query()->where('status', 'active')->value('id')
            ?? Period::query()->orderByDesc('year')->value('id');

        $this->form->fill([
            'period_id' => $activePeriodId,
            'barcode' => null,
            'old_inventory_number' => null,
            'description' => null,
            'category_id' => null,
            'type_brand' => null,
            'specification_serial' => null,
            'quantity' => 1,
            'unit' => 'UNIT',
            'acquisition_year' => null,
            'acquisition_price' => null,
            'location_id' => null,
            'location_name' => null,
            'sub_location' => null,
            'condition' => 'Baik',
            'usage_status' => null,
            'pic' => null,
            'verification_date' => now('Asia/Makassar')->format('Y-m-d'),
            'photo_path' => null,
            'notes' => null,
        ]);
    }

    public function form(Form $form): Form
    {
        return $form
            ->schema([
                Forms\Components\Section::make('Identitas Barang Temuan / Tambahan')
                    ->schema([
                        Forms\Components\Select::make('period_id')
                            ->label('Periode Pendataan')
                            ->options(fn () => Period::query()
                                ->where('status', 'active')
                                ->orderByDesc('year')
                                ->get()
                                ->mapWithKeys(fn (Period $p): array => [$p->id => "{$p->year} ({$p->status})"])
                                ->all())
                            ->required(),

                        Forms\Components\TextInput::make('barcode')
                            ->label('Nomor Barcode (Opsional)')
                            ->maxLength(50)
                            ->helperText('Kosongkan bila barang belum memiliki barcode resmi; pertahankan format string/leading zero.'),

                        Forms\Components\TextInput::make('old_inventory_number')
                            ->label('No. Inventaris Lama / Referensi')
                            ->maxLength(100),

                        Forms\Components\TextInput::make('description')
                            ->label('Deskripsi Barang')
                            ->required()
                            ->maxLength(255),

                        Forms\Components\Select::make('category_id')
                            ->label('Kategori Barang')
                            ->options(fn () => Category::query()
                                ->where('is_active', true)
                                ->orderBy('name')
                                ->pluck('name', 'id')
                                ->all())
                            ->searchable(),

                        Forms\Components\TextInput::make('type_brand')
                            ->label('Tipe / Merk')
                            ->maxLength(150),

                        Forms\Components\TextInput::make('specification_serial')
                            ->label('Spesifikasi / No. Seri')
                            ->maxLength(255),
                    ])
                    ->columns(2),

                Forms\Components\Section::make('Detail Fisik, Lokasi & Verifikasi')
                    ->schema([
                        Forms\Components\TextInput::make('quantity')
                            ->label('Jumlah')
                            ->numeric()
                            ->minValue(0.001)
                            ->step('0.001')
                            ->default(1)
                            ->required(),

                        Forms\Components\TextInput::make('unit')
                            ->label('Satuan')
                            ->maxLength(50)
                            ->default('UNIT')
                            ->required(),

                        Forms\Components\TextInput::make('acquisition_year')
                            ->label('Tahun Perolehan')
                            ->numeric()
                            ->minValue(1900)
                            ->maxValue(2100),

                        Forms\Components\TextInput::make('acquisition_price')
                            ->label('Harga Perolehan')
                            ->numeric()
                            ->minValue(0)
                            ->step('0.01'),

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

                        Forms\Components\TextInput::make('condition')
                            ->label('Kondisi')
                            ->maxLength(100)
                            ->default('Baik'),

                        Forms\Components\TextInput::make('usage_status')
                            ->label('Status Penggunaan')
                            ->maxLength(100),

                        Forms\Components\TextInput::make('pic')
                            ->label('PIC')
                            ->maxLength(150),

                        Forms\Components\DatePicker::make('verification_date')
                            ->label('Tanggal Pendataan')
                            ->native(false),

                        Forms\Components\FileUpload::make('photo_path')
                            ->label('Foto Barang')
                            ->image()
                            ->disk('public')
                            ->directory('asset-photos')
                            ->imageEditor()
                            ->maxSize(5120)
                            ->columnSpanFull(),

                        Forms\Components\Textarea::make('notes')
                            ->label('Catatan Lapangan')
                            ->rows(3)
                            ->columnSpanFull(),
                    ])
                    ->columns(2),
            ])
            ->statePath('data');
    }

    public function save(): void
    {
        $state = $this->form->getState();

        try {
            $result = DB::transaction(function () use ($state): array {
                /** @var User|null $currentUser */
                $currentUser = Auth::user();
                $isAdmin = $currentUser?->isAdmin() ?? false;

                $period = Period::query()->whereKey($state['period_id'])->lockForUpdate()->firstOrFail();
                if ($period->status === 'closed') {
                    throw new RuntimeException("Periode {$period->year} sudah ditutup.");
                }

                $barcode = filled($state['barcode'] ?? null) ? trim((string) $state['barcode']) : null;
                if ($barcode !== null && Asset::query()->where('barcode', $barcode)->exists()) {
                    throw new RuntimeException("Barcode \"{$barcode}\" sudah terdaftar pada aset lain.");
                }

                $asset = Asset::create([
                    'barcode' => $barcode,
                    'registration_status' => $isAdmin ? 'registered' : 'pending',
                    'registered_at' => $isAdmin ? now() : null,
                ]);

                $locationId = $state['location_id'] ?? null;
                $locationName = filled($state['location_name'] ?? null) ? trim((string) $state['location_name']) : null;
                if (! $locationId && $locationName) {
                    $location = Location::query()
                        ->whereRaw('LOWER(TRIM(name)) = ?', [mb_strtolower($locationName)])
                        ->first();
                    $locationId = $location?->id;
                }

                $verificationDate = $state['verification_date'] ?? null;
                $record = AssetRecord::create([
                    'asset_id' => $asset->id,
                    'period_id' => $period->id,
                    'category_id' => $state['category_id'] ?? null,
                    'location_id' => $locationId,
                    'location_name' => $locationName,
                    'old_inventory_number' => filled($state['old_inventory_number'] ?? null) ? trim((string) $state['old_inventory_number']) : null,
                    'description' => trim((string) $state['description']),
                    'type_brand' => filled($state['type_brand'] ?? null) ? trim((string) $state['type_brand']) : null,
                    'specification_serial' => filled($state['specification_serial'] ?? null) ? trim((string) $state['specification_serial']) : null,
                    'unit' => filled($state['unit'] ?? null) ? trim((string) $state['unit']) : 'UNIT',
                    'quantity' => $state['quantity'] ?? 1,
                    'acquisition_year' => $state['acquisition_year'] ?? null,
                    'acquisition_price' => $state['acquisition_price'] ?? null,
                    'price_confirmed' => false,
                    'sub_location' => filled($state['sub_location'] ?? null) ? trim((string) $state['sub_location']) : null,
                    'condition' => filled($state['condition'] ?? null) ? trim((string) $state['condition']) : null,
                    'usage_status' => filled($state['usage_status'] ?? null) ? trim((string) $state['usage_status']) : null,
                    'pic' => filled($state['pic'] ?? null) ? trim((string) $state['pic']) : null,
                    'notes' => filled($state['notes'] ?? null) ? trim((string) $state['notes']) : null,
                    'photo_path' => $state['photo_path'] ?? null,
                    'verification_status' => $verificationDate ? 'verified' : 'date_missing',
                    'verification_date' => $verificationDate,
                    'source_sheet' => 'additional_field',
                    'source_row' => null,
                    'source_file_hash' => null,
                    'source_payload' => [
                        'origin' => 'tambah_barang_tambahan_page',
                        'created_by' => Auth::id(),
                        'barcode' => $barcode,
                        'description' => trim((string) $state['description']),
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
                        'asset_record_id' => $record->id,
                        'period_id' => $period->id,
                        'barcode' => $barcode,
                        'registration_status' => $asset->registration_status,
                        'photo_path' => $record->photo_path,
                    ],
                ]);

                return [
                    'asset_id' => $asset->id,
                    'status' => $asset->registration_status,
                ];
            });

            $this->mount();

            Notification::make()
                ->title('Barang tambahan berhasil disimpan')
                ->body("ID Aset #{$result['asset_id']} tersimpan dengan status registrasi: {$result['status']}.")
                ->success()
                ->send();
        } catch (\Throwable $e) {
            Notification::make()
                ->title('Gagal menyimpan barang tambahan')
                ->body($e->getMessage())
                ->danger()
                ->send();
        }
    }
}
