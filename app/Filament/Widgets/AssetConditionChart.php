<?php

namespace App\Filament\Widgets;

use App\Filament\Support\UnitScope;
use App\Models\AssetRecord;
use App\Models\Period;
use Filament\Widgets\ChartWidget;

class AssetConditionChart extends ChartWidget
{
    protected static ?string $heading = 'Distribusi Kondisi Barang';

    protected static ?int $sort = 3;

    protected static ?string $maxHeight = '260px';

    protected function getData(): array
    {
        $activePeriod = Period::query()->where('status', 'active')->orderByDesc('year')->first()
            ?? Period::query()->orderByDesc('year')->first();

        $scopedLocationId = UnitScope::scopedLocationId();

        $rows = AssetRecord::query()
            ->when($activePeriod, fn ($q) => $q->where('period_id', $activePeriod->id))
            ->when($scopedLocationId !== null, fn ($q) => $q->where('location_id', $scopedLocationId))
            ->selectRaw("COALESCE(NULLIF(TRIM(`condition`), ''), 'Tidak Tercatat') as cond_label, COUNT(*) as total")
            ->groupBy('cond_label')
            ->orderByDesc('total')
            ->get();

        $palette = [
            '#0284c7',
            '#10b981',
            '#f59e0b',
            '#ef4444',
            '#06b6d4',
            '#64748b',
        ];

        $count = $rows->count();
        $colors = [];
        for ($i = 0; $i < $count; $i++) {
            $colors[] = $palette[$i % count($palette)];
        }

        return [
            'datasets' => [
                [
                    'label' => 'Jumlah Record',
                    'data' => $rows->pluck('total')->map(fn ($v) => (int) $v)->all(),
                    'backgroundColor' => $colors,
                    'borderColor' => '#ffffff',
                    'borderWidth' => 2,
                ],
            ],
            'labels' => $rows->pluck('cond_label')->all(),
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
