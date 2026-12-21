<?php

namespace App\Http\Controllers;

use App\Models\Asset;
use App\Models\AssetRecord;
use App\Models\Period;
use App\Models\StockOpname;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\Request;
use Illuminate\Http\Response;

class ReportPdfController extends Controller
{
    public function export(Request $request): Response
    {
        $reportType = (string) $request->query('report_type', 'reconciliation');
        $periodId = (int) $request->query('period_id', 0);
        $verification = $request->query('verification_status');

        $period = $periodId > 0 ? Period::query()->find($periodId) : null;

        [$title, $headers, $rows, $filename] = $this->buildDataset(
            $reportType,
            $periodId,
            filled($verification) ? (string) $verification : null
        );

        $pdf = Pdf::loadView('reports.pdf-export', [
            'title' => $title,
            'periodLabel' => $period ? "{$period->year} ({$period->status})" : 'Semua Periode',
            'verificationLabel' => filled($verification) ? (string) $verification : 'Semua Status',
            'generatedAt' => now('Asia/Makassar')->format('d M Y H:i') . ' WITA',
            'headers' => $headers,
            'rows' => array_slice($rows, 0, 500),
            'totalRows' => count($rows),
        ])->setPaper('a4', 'landscape');

        return $pdf->download($filename);
    }

    /**
     * @return array{0: string, 1: array<int, string>, 2: array<int, array<int, string|int|float>>, 3: string}
     */
    private function buildDataset(string $reportType, int $periodId, ?string $verification): array
    {
        if ($reportType === 'stock_opname') {
            $items = StockOpname::query()
                ->with(['asset', 'period', 'location'])
                ->when($periodId > 0, fn ($q) => $q->where('period_id', $periodId))
                ->orderByDesc('id')
                ->get();

            $rows = [];
            foreach ($items as $item) {
                $rows[] = [
                    $item->period?->year ?? '-',
                    $item->asset?->barcode ?: '-',
                    $item->description ?? '-',
                    $item->location?->code ?? ($item->location_name ?? '-'),
                    $item->condition ?? '-',
                    $item->quantity ?? 0,
                    $item->pic ?? '-',
                    $item->inspection_date?->format('Y-m-d') ?? '-',
                    $item->approval_status,
                ];
            }

            return [
                'Laporan Hasil Stock Opname',
                ['Periode', 'Barcode', 'Deskripsi', 'Lokasi', 'Kondisi', 'Qty', 'PIC', 'Tgl Cek', 'Status'],
                $rows,
                'laporan-stock-opname.pdf',
            ];
        }

        if ($reportType === 'inventory' || $reportType === 'condition') {
            $records = AssetRecord::query()
                ->with(['asset', 'location', 'category', 'period'])
                ->when($periodId > 0, fn ($q) => $q->where('period_id', $periodId))
                ->when($verification !== null, fn ($q) => $q->where('verification_status', $verification))
                ->orderBy('source_row')
                ->get();

            $rows = [];
            foreach ($records as $rec) {
                $rows[] = [
                    $rec->period?->year ?? '-',
                    $rec->asset?->barcode ?: '-',
                    $rec->description,
                    $rec->category?->name ?? '-',
                    $rec->location?->code ?? ($rec->location_name ?? '-'),
                    $rec->quantity ?? 0,
                    $rec->unit ?? '-',
                    $rec->condition ?? '-',
                    $rec->pic ?? '-',
                    $rec->verification_status,
                ];
            }

            return [
                $reportType === 'condition' ? 'Laporan Kondisi & Verifikasi Aset' : 'Laporan Inventarisasi Aset',
                ['Periode', 'Barcode', 'Deskripsi', 'Kategori', 'Lokasi', 'Qty', 'Satuan', 'Kondisi', 'PIC', 'Verifikasi'],
                $rows,
                $reportType === 'condition' ? 'laporan-kondisi-aset.pdf' : 'laporan-inventarisasi-aset.pdf',
            ];
        }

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
                $status,
            ];
        }

        return [
            'Laporan Rekonsiliasi Periode (2020 vs 2026)',
            ['Barcode', 'Deskripsi', 'Lok 2020', 'Lok 2026', 'Qty 2020', 'Qty 2026', 'Kond 2020', 'Kond 2026', 'Status'],
            $rows,
            'laporan-rekonsiliasi-2020-2026.pdf',
        ];
    }
}
