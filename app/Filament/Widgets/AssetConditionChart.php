<?php

namespace App\Filament\Widgets;

use App\Models\AssetRecord;
use App\Models\Period;
use Filament\Widgets\ChartWidget;

class AssetConditionChart extends ChartWidget
{
    protected static ?string $heading = 'Distribusi Kondisi Barang';

    protected static ?int $sort = 3;

    protected function getData(): array
    {
        $activePeriod = Period::query()->where('status', 'active')->orderByDesc('year')->first()
            ?? Period::query()->orderByDesc('year')->first();

        $rows = AssetRecord::query()
            ->when($activePeriod, fn ($q) => $q->where('period_id', $activePeriod->id))
            ->selectRaw("COALESCE(NULLIF(TRIM(`condition`), ''), 'Tidak Tercatat') as cond_label, COUNT(*) as total")
            ->groupBy('cond_label')
            ->orderByDesc('total')
            ->get();

        return [
            'datasets' => [
                [
                    'label' => 'Jumlah Record',
                    'data' => $rows->pluck('total')->map(fn ($v) => (int) $v)->all(),
                ],
            ],
            'labels' => $rows->pluck('cond_label')->all(),
        ];
    }

    protected function getType(): string
    {
        return 'doughnut';
    }
}
