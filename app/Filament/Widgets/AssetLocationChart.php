<?php

namespace App\Filament\Widgets;

use App\Models\AssetRecord;
use App\Models\Period;
use Filament\Widgets\ChartWidget;

class AssetLocationChart extends ChartWidget
{
    protected static ?string $heading = 'Top 10 Sebaran Lokasi Aset';

    protected static ?int $sort = 4;

    protected function getData(): array
    {
        $activePeriod = Period::query()->where('status', 'active')->orderByDesc('year')->first()
            ?? Period::query()->orderByDesc('year')->first();

        $rows = AssetRecord::query()
            ->when($activePeriod, fn ($q) => $q->where('period_id', $activePeriod->id))
            ->selectRaw("COALESCE(NULLIF(TRIM(location_name), ''), 'Tanpa Lokasi') as loc_label, COUNT(*) as total")
            ->groupBy('loc_label')
            ->orderByDesc('total')
            ->limit(10)
            ->get();

        return [
            'datasets' => [
                [
                    'label' => 'Jumlah Aset',
                    'data' => $rows->pluck('total')->map(fn ($v) => (int) $v)->all(),
                ],
            ],
            'labels' => $rows->pluck('loc_label')->all(),
        ];
    }

    protected function getType(): string
    {
        return 'bar';
    }
}
