<?php

namespace App\Filament\Widgets;

use App\Filament\Support\UnitScope;
use App\Models\Asset;
use App\Models\Period;
use Filament\Widgets\ChartWidget;
use Illuminate\Database\Eloquent\Builder;

class VerificationProgressChart extends ChartWidget
{
    protected static ?string $heading = 'Progres Verifikasi Aset (Tahun Dipilih vs Total DB)';

    protected static ?int $sort = 5;

    protected static ?string $maxHeight = '260px';

    public ?string $filter = null;

    protected function getFilters(): ?array
    {
        $years = Period::query()
            ->orderByDesc('year')
            ->pluck('year', 'year')
            ->mapWithKeys(fn ($year): array => [(string) $year => "Tahun {$year}"])
            ->all();

        if ($this->filter === null && $years !== []) {
            $this->filter = (string) array_key_first($years);
        }

        return $years ?: [(string) now()->year => 'Tahun ' . now()->year];
    }

    protected function getData(): array
    {
        $selectedYear = (int) ($this->filter ?? now()->year);
        $scopedLocationId = UnitScope::scopedLocationId();

        // Total keseluruhan aset di database (ter-scope ke unit jika Admin Unit)
        $totalAssetsQuery = Asset::query();
        if ($scopedLocationId !== null) {
            $totalAssetsQuery->whereHas('records', fn (Builder $q): Builder => $q->where('location_id', $scopedLocationId));
        }
        $totalAssets = $totalAssetsQuery->count();

        // Aset yang terverifikasi / terinventarisasi pada tahun terpilih
        $verifiedInYearQuery = Asset::query()->whereHas('records', function (Builder $q) use ($selectedYear, $scopedLocationId): void {
            $q->whereHas('period', function (Builder $p) use ($selectedYear): void {
                $p->where('year', $selectedYear);
            })->whereIn('verification_status', ['verified', 'approved', 'validated']);

            if ($scopedLocationId !== null) {
                $q->where('location_id', $scopedLocationId);
            }
        });
        $verifiedInYear = $verifiedInYearQuery->count();

        $remaining = max(0, $totalAssets - $verifiedInYear);

        return [
            'datasets' => [
                [
                    'label' => "Terverifikasi {$selectedYear}",
                    'data' => [$verifiedInYear, $remaining],
                    'backgroundColor' => ['#0284c7', '#cbd5e1'],
                    'borderColor' => '#ffffff',
                    'borderWidth' => 2,
                ],
            ],
            'labels' => [
                "Terverifikasi {$selectedYear} ({$verifiedInYear})",
                "Belum Terverifikasi / Sisa DB ({$remaining} dari {$totalAssets})",
            ],
        ];
    }

    protected function getOptions(): array
    {
        return [
            'maintainAspectRatio' => false,
            'plugins' => [
                'legend' => [
                    'position' => 'bottom',
                ],
            ],
        ];
    }

    protected function getType(): string
    {
        return 'doughnut';
    }
}
