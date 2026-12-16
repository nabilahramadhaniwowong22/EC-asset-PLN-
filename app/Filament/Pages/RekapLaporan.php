<?php

namespace App\Filament\Pages;

use App\Models\Asset;
use App\Models\AssetRecord;
use App\Models\Period;
use App\Models\StockOpname;
use Filament\Forms;
use Filament\Forms\Concerns\InteractsWithForms;
use Filament\Forms\Contracts\HasForms;
use Filament\Forms\Form;
use Filament\Pages\Page;
use OpenSpout\Common\Entity\Row;
use OpenSpout\Writer\XLSX\Writer;
use Symfony\Component\HttpFoundation\StreamedResponse;

class RekapLaporan extends Page implements HasForms
{
    use InteractsWithForms;

    protected static ?string $navigationIcon = 'heroicon-o-document-chart-bar';

    protected static ?string $navigationGroup = 'Pelaporan';

    protected static ?string $navigationLabel = 'Manajemen Laporan';

    protected static ?string $title = 'Manajemen Laporan & Rekapitulasi Aset';

    protected static string $view = 'filament.pages.rekap-laporan';

    public ?array $filterData = [];

    public function mount(): void
    {
        $activePeriodId = Period::query()->where('status', 'active')->value('id')
            ?? Period::query()->orderByDesc('year')->value('id');

        $this->form->fill([
            'report_type' => 'reconciliation',
            'period_id' => $activePeriodId,
            'verification_status' => null,
        ]);
    }

    public function form(Form $form): Form
    {
        return $form
            ->schema([
                Forms\Components\Section::make('Pengaturan Jenis Laporan & Filter')
                    ->schema([
                        Forms\Components\Select::make('report_type')
                            ->label('Jenis Laporan')
                            ->options([
                                'inventory' => 'Laporan Inventarisasi Aset',
                                'stock_opname' => 'Laporan Hasil Stock Opname',
                                'condition' => 'Laporan Kondisi & Verifikasi Aset',
                                'reconciliation' => 'Laporan Rekonsiliasi Periode (2020 vs 2026)',
                            ])
                            ->default('reconciliation')
                            ->required()
                            ->live(),

                        Forms\Components\Select::make('period_id')
                            ->label('Periode Target')
                            ->options(fn () => Period::query()
                                ->orderByDesc('year')
                                ->get()
                                ->mapWithKeys(fn (Period $p): array => [$p->id => "{$p->year} ({$p->status})"])
                                ->all())
                            ->live(),

                        Forms\Components\Select::make('verification_status')
                            ->label('Status Verifikasi')
                            ->options([
                                'reference' => 'Referensi (reference)',
                                'verified' => 'Terverifikasi (verified)',
                                'date_missing' => 'Tanggal Kosong (date_missing)',
                                'unverified' => 'Belum Terverifikasi (unverified)',
                            ])
                            ->live(),
                    ])
                    ->columns(3),
            ])
            ->statePath('filterData');
    }

    /**
     * Ringkasan metrik utama sesuai periode dan filter aktif.
     *
     * @return array<string, mixed>
     */
    public function getSummaryStatsProperty(): array
    {
        $state = $this->form->getState();
        $periodId = (int) ($state['period_id'] ?? 0);
        $verification = $state['verification_status'] ?? null;

        $recordsQuery = AssetRecord::query()
            ->when($periodId > 0, fn ($q) => $q->where('period_id', $periodId))
            ->when(filled($verification), fn ($q) => $q->where('verification_status', $verification));

        $totalRecords = (clone $recordsQuery)->count();
        $totalQty = (float) ((clone $recordsQuery)->sum('quantity') ?? 0);
        $totalPrice = (float) ((clone $recordsQuery)->sum('acquisition_price') ?? 0);

        $verifiedCount = (clone $recordsQuery)->where('verification_status', 'verified')->count();
        $dateMissingCount = (clone $recordsQuery)->where('verification_status', 'date_missing')->count();
        $unverifiedCount = (clone $recordsQuery)->where('verification_status', 'unverified')->count();

        $pendingAssets = Asset::query()->where('registration_status', 'pending')->count();
        $archivedAssets = Asset::query()->where('registration_status', 'archived')->count();

        $opnameApproved = StockOpname::query()
            ->when($periodId > 0, fn ($q) => $q->where('period_id', $periodId))
            ->where('approval_status', 'approved')
            ->count();

        return [
            'total_records' => $totalRecords,
            'total_qty' => $totalQty,
            'total_price' => $totalPrice,
            'verified_count' => $verifiedCount,
            'date_missing_count' => $dateMissingCount,
            'unverified_count' => $unverifiedCount,
            'pending_assets' => $pendingAssets,
            'archived_assets' => $archivedAssets,
            'opname_approved' => $opnameApproved,
        ];
    }

    /**
     * Data baris laporan dinamis berdasarkan jenis laporan terpilih.
     *
     * @return array{headers: array<int, string>, rows: array<int, array<int, string|int|float>>, filename: string}
     */
    public function getReportDatasetProperty(): array
    {
        $state = $this->form->getState();
        $reportType = (string) ($state['report_type'] ?? 'reconciliation');
        $periodId = (int) ($state['period_id'] ?? 0);
        $verification = $state['verification_status'] ?? null;

        if ($reportType === 'stock_opname') {
            $items = StockOpname::query()
                ->with(['asset', 'assetRecord', 'location', 'period'])
                ->when($periodId > 0, fn ($q) => $q->where('period_id', $periodId))
                ->orderByDesc('id')
                ->get();

            $rows = [];
            foreach ($items as $item) {
                $rows[] = [
                    $item->period?->year ?? '-',
                    $item->asset?->barcode ?: '-',
                    $item->assetRecord?->description ?? '-',
                    $item->location?->code ?? '-',
                    $item->condition_found ?? '-',
                    $item->quantity_found ?? 0,
                    $item->pic_found ?? '-',
                    $item->verification_date?->format('Y-m-d') ?? '-',
                    $item->approval_status,
                ];
            }

            return [
                'headers' => ['Periode', 'Barcode', 'Deskripsi', 'Kode Lokasi', 'Kondisi', 'Qty Ditemukan', 'PIC', 'Tgl Cek', 'Status Validasi'],
                'rows' => $rows,
                'filename' => 'laporan-stock-opname.xlsx',
            ];
        }

        if ($reportType === 'inventory' || $reportType === 'condition') {
            $records = AssetRecord::query()
                ->with(['asset', 'location', 'category', 'period'])
                ->when($periodId > 0, fn ($q) => $q->where('period_id', $periodId))
                ->when(filled($verification), fn ($q) => $q->where('verification_status', $verification))
                ->orderBy('source_row')
                ->get();

            $rows = [];
            foreach ($records as $rec) {
                $rows[] = [
                    $rec->period?->year ?? '-',
                    $rec->asset?->barcode ?: '-',
                    $rec->description,
                    $rec->category?->name ?? '-',
                    $rec->location?->code ?? '-',
                    $rec->location_name ?? '-',
                    $rec->quantity ?? 0,
                    $rec->unit ?? '-',
                    $rec->condition ?? '-',
                    $rec->pic ?? '-',
                    $rec->verification_status,
                ];
            }

            return [
                'headers' => ['Periode', 'Barcode', 'Deskripsi', 'Kategori', 'Kode Lokasi', 'Nama Lokasi', 'Qty', 'Satuan', 'Kondisi', 'PIC', 'Status Verifikasi'],
                'rows' => $rows,
                'filename' => $reportType === 'condition' ? 'laporan-kondisi-aset.xlsx' : 'laporan-inventarisasi-aset.xlsx',
            ];
        }

        // Default: Rekonsiliasi 2020 vs 2026
        $period2020 = Period::query()->where('year', 2020)->first();
        $period2026 = Period::query()->where('year', 2026)->first();

        $records2020 = $period2020
            ? AssetRecord::query()->with('location')->where('period_id', $period2020->id)->get()->keyBy('asset_id')
            : collect();

        $records2026 = $period2026
            ? AssetRecord::query()->with('location')->where('period_id', $period2026->id)->get()->keyBy('asset_id')
            : collect();

        $assetIds = $records2020->keys()->merge($records2026->keys())->unique();
        $assets = Asset::query()->whereIn('id', $assetIds)->get()->keyBy('id');

        $rows = [];
        foreach ($assetIds as $assetId) {
            /** @var Asset|null $asset */
            $asset = $assets->get($assetId);
            /** @var AssetRecord|null $r20 */
            $r20 = $records2020->get($assetId);
            /** @var AssetRecord|null $r26 */
            $r26 = $records2026->get($assetId);

            $status = match (true) {
                $r20 !== null && $r26 !== null => 'Ada di 2020 & 2026',
                $r20 !== null && $r26 === null => 'Hanya di 2020',
                default => 'Baru / Tambahan di 2026',
            };

            $rows[] = [
                $asset?->barcode ?: '-',
                $r26?->description ?? $r20?->description ?? '-',
                $r20?->location?->code ?? '-',
                $r26?->location?->code ?? '-',
                $r20?->quantity ?? '-',
                $r26?->quantity ?? '-',
                $r20?->condition ?? '-',
                $r26?->condition ?? '-',
                $r20?->pic ?? '-',
                $r26?->pic ?? '-',
                $status,
            ];
        }

        return [
            'headers' => ['Barcode', 'Deskripsi', 'Lokasi 2020', 'Lokasi 2026', 'Qty 2020', 'Qty 2026', 'Kondisi 2020', 'Kondisi 2026', 'PIC 2020', 'PIC 2026', 'Status Rekonsiliasi'],
            'rows' => $rows,
            'filename' => 'laporan-rekonsiliasi-2020-2026.xlsx',
        ];
    }

    public function exportReportXlsx(): StreamedResponse
    {
        $dataset = $this->reportDataset;
        $headers = $dataset['headers'];
        $rows = $dataset['rows'];
        $filename = $dataset['filename'];

        return response()->streamDownload(function () use ($headers, $rows): void {
            $writer = new Writer();
            $writer->openToFile('php://output');

            $writer->addRow(Row::fromValues($headers));

            foreach ($rows as $row) {
                $writer->addRow(Row::fromValues($row));
            }

            $writer->close();
        }, $filename, [
            'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
        ]);
    }
}
