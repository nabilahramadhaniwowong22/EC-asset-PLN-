<?php

namespace App\Filament\Pages;

use App\Filament\Support\UnitScope;
use App\Models\Period;
use App\Models\User;
use App\Services\ImportService;
use Filament\Forms;
use Filament\Forms\Concerns\InteractsWithForms;
use Filament\Forms\Contracts\HasForms;
use Filament\Forms\Form;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Illuminate\Support\Facades\Auth;

class ImportExcel extends Page implements HasForms
{
    use InteractsWithForms;

    protected static ?string $navigationIcon = 'heroicon-o-arrow-up-tray';

    protected static ?string $navigationGroup = 'Operasional';

    protected static ?string $navigationLabel = 'Import Data Excel';

    protected static ?string $title = 'Import & Migrasi Data Excel';

    protected static string $view = 'filament.pages.import-excel';

    public ?array $data = [];

    /** @var array<string, mixed>|null */
    public ?array $previewResult = null;

    public static function canAccess(): bool
    {
        /** @var User|null $user */
        $user = Auth::user();

        if (! $user instanceof User || ! (bool) $user->is_active) {
            return false;
        }

        if ($user->isAdmin()) {
            return true;
        }

        return in_array($user->role, ['unit_admin', 'admin_unit'], true)
            && $user->location_id !== null;
    }

    public function mount(): void
    {
        $defaultPeriodId = Period::query()->where('status', 'active')->value('id')
            ?? Period::query()->orderByDesc('year')->value('id');

        $this->form->fill([
            'period_id' => $defaultPeriodId,
            'location_id' => UnitScope::defaultLocationId(),
            'sheet_type' => '2026',
            'file_path' => null,
        ]);
    }

    public function form(Form $form): Form
    {
        $scopedLocationId = UnitScope::scopedLocationId();

        return $form
            ->schema([
                Forms\Components\Section::make('Pengaturan File, Periode & Unit')
                    ->schema([
                        Forms\Components\Select::make('period_id')
                            ->label('Periode Tujuan')
                            ->options(fn () => Period::query()->orderByDesc('year')->get()->mapWithKeys(
                                fn (Period $p) => [$p->id => "{$p->year} ({$p->status})"]
                            ))
                            ->required(),

                        Forms\Components\Select::make('location_id')
                            ->label('Unit / Lokasi Tujuan')
                            ->options(fn (): array => UnitScope::locationOptions(user: null, onlyScopedUnit: $scopedLocationId !== null))
                            ->default(fn (): ?int => UnitScope::defaultLocationId())
                            ->placeholder('Sesuai Kolom Excel')
                            ->disabled($scopedLocationId !== null)
                            ->dehydrated(true)
                            ->required($scopedLocationId !== null)
                            ->searchable(),

                        Forms\Components\Select::make('sheet_type')
                            ->label('Jenis Sheet Sumber')
                            ->options([
                                '2020' => 'Referensi 2020 (16 kolom)',
                                '2026' => 'Data 2026 (25 kolom)',
                            ])
                            ->required(),

                        Forms\Components\FileUpload::make('file_path')
                            ->label('File Excel (.xlsx)')
                            ->disk('local')
                            ->directory('imports/ec-asset')
                            ->acceptedFileTypes([
                                'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
                            ])
                            ->required()
                            ->columnSpanFull(),
                    ])
                    ->columns(3),
            ])
            ->statePath('data');
    }

    public function analyzeFile(ImportService $importService): void
    {
        $state = $this->form->getState();
        $filePath = is_array($state['file_path']) ? reset($state['file_path']) : $state['file_path'];

        if (! $filePath) {
            Notification::make()
                ->title('Pilih file Excel terlebih dahulu.')
                ->danger()
                ->send();

            return;
        }

        $scopedLocationId = UnitScope::scopedLocationId();
        $forcedLocationId = $scopedLocationId ?? (! empty($state['location_id']) ? (int) $state['location_id'] : null);

        try {
            $result = $importService->analyze(
                (string) $filePath,
                (string) $state['sheet_type'],
                (int) $state['period_id'],
                $forcedLocationId
            );

            $this->previewResult = [
                'file_path' => (string) $filePath,
                'sheet_type' => (string) $state['sheet_type'],
                'period_id' => (int) $state['period_id'],
                'forced_location_id' => $forcedLocationId,
                'file_hash' => $result['file_hash'],
                'sheet_name' => $result['sheet_name'],
                'period_year' => $result['period']->year,
                'valid_count' => count($result['valid_rows']),
                'skipped_duplicate_imports' => $result['skipped_duplicate_imports'],
                'errors' => $result['errors'],
                'valid_rows' => $result['valid_rows'],
            ];

            Notification::make()
                ->title('Analisis file selesai')
                ->body('Baris valid: ' . count($result['valid_rows']) . ' | Error: ' . count($result['errors']))
                ->success()
                ->send();
        } catch (\Throwable $e) {
            Notification::make()
                ->title('Gagal menganalisis file')
                ->body($e->getMessage())
                ->danger()
                ->send();
        }
    }

    public function confirmImport(ImportService $importService): void
    {
        if (! $this->previewResult) {
            Notification::make()
                ->title('Jalankan analisis preview terlebih dahulu.')
                ->danger()
                ->send();

            return;
        }

        try {
            $period = Period::query()->findOrFail($this->previewResult['period_id']);
            $scopedLocationId = UnitScope::scopedLocationId();
            $forcedLocationId = $scopedLocationId ?? ($this->previewResult['forced_location_id'] ?? null);

            $analysis = [
                'file_hash' => $this->previewResult['file_hash'],
                'sheet_name' => $this->previewResult['sheet_name'],
                'period' => $period,
                'forced_location_id' => $forcedLocationId,
                'valid_rows' => $this->previewResult['valid_rows'],
                'skipped_duplicate_imports' => $this->previewResult['skipped_duplicate_imports'],
                'errors' => $this->previewResult['errors'],
            ];

            $summary = $importService->commit($analysis, (int) Auth::id(), false);
            $this->previewResult = null;

            Notification::make()
                ->title('Import berhasil disimpan')
                ->body("Berhasil diimpor: {$summary['imported_count']} baris | Duplikat dilewati: {$summary['skipped_duplicates']}")
                ->success()
                ->send();
        } catch (\Throwable $e) {
            Notification::make()
                ->title('Import dibatalkan')
                ->body($e->getMessage())
                ->danger()
                ->send();
        }
    }
}
