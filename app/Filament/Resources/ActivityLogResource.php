<?php

namespace App\Http\Controllers;

use App\Filament\Support\UnitScope;
use App\Models\Asset;
use App\Models\AssetRecord;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\View\View;

class AssetLabelController extends Controller
{
    public function show(Asset $asset): View
    {
        $scopedLocationId = UnitScope::scopedLocationId();
        $asset->load(['records.period', 'records.location', 'records.category']);

        if ($scopedLocationId !== null) {
            $inUnit = $asset->records->contains(
                fn (AssetRecord $record): bool => (int) $record->location_id === $scopedLocationId
            );

            abort_unless($inUnit, 403, 'Aset ini berada di luar unit kerja Anda.');
        }

        return $this->renderLabels(collect([$asset]));
    }

    public function batch(Request $request): View
    {
        $ids = collect(explode(',', (string) $request->query('ids', '')))
            ->map(fn (string $id): int => (int) trim($id))
            ->filter(fn (int $id): bool => $id > 0)
            ->unique()
            ->values();

        if ($ids->isEmpty()) {
            abort(400, 'Pilih minimal satu aset untuk mencetak label massal.');
        }

        $scopedLocationId = UnitScope::scopedLocationId();

        $assets = Asset::query()
            ->with(['records.period', 'records.location', 'records.category'])
            ->whereIn('id', $ids)
            ->when($scopedLocationId !== null, function ($query) use ($scopedLocationId): void {
                $query->whereHas('records', fn ($r) => $r->where('location_id', $scopedLocationId));
            })
            ->orderBy('id')
            ->limit(100)
            ->get();

        return $this->renderLabels($assets);
    }

    /**
     * @param  Collection<int, Asset>  $assets
     */
    private function renderLabels(Collection $assets): View
    {
        $items = $assets->values()->map(function (Asset $asset, int $index): array {
            /** @var AssetRecord|null $latest */
            $latest = $asset->records
                ->sortByDesc(fn (AssetRecord $r): int => (int) ($r->period?->year ?? 0))
                ->first();

            $rawBarcode = trim((string) ($asset->barcode ?? ''));
            $barcodeValue = $rawBarcode !== ''
                ? $rawBarcode
                : 'AST' . str_pad((string) $asset->id, 6, '0', STR_PAD_LEFT);

            $locationCode = trim((string) ($latest?->location?->code ?? ''));
            $locationName = trim((string) ($latest?->location_name ?? $latest?->location?->name ?? ''));
            $subLocation = trim((string) ($latest?->sub_location ?? ''));

            $roomText = $subLocation !== ''
                ? $subLocation
                : ($locationName !== '' ? $locationName : '-');

            $rightCode = $locationCode !== ''
                ? strtoupper($locationCode)
                : ($locationName !== '' ? strtoupper(mb_substr($locationName, 0, 4)) : 'UMUM');

            $seqNumber = $latest?->source_row ?: ($index + 1);

            return [
                'id' => $asset->id,
                'barcode' => $barcodeValue,
                'barcode_display' => '*' . $barcodeValue . '*',
                'description' => strtoupper(trim((string) ($latest?->description ?? 'ASET TANPA DESKRIPSI'))),
                'room' => strtoupper($roomText),
                'right_code' => $rightCode,
                'seq_number' => $seqNumber,
                'period' => $latest?->period?->year ?? '-',
            ];
        });

        return view('assets.labels-print', [
            'items' => $items,
        ]);
    }
}
