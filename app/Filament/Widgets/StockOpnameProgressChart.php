<?php

namespace App\Filament\Widgets;

use App\Models\Period;
use App\Models\StockOpname;
use Filament\Widgets\ChartWidget;

class StockOpnameProgressChart extends ChartWidget
{
    protected static ?string $heading = 'Progres Validasi Stock Opname';

    protected static ?int $sort = 2;

    protected function getData(): array
    {
        $activePeriod = Period::query()->where('status', 'active')->orderByDesc('year')->first()
            ?? Period::query()->orderByDesc('year')->first();

        $baseQuery = StockOpname::query()
            ->when($activePeriod, fn ($q) => $q->where('period_id', $activePeriod->id));

        $statuses = ['draft', 'pending', 'revision', 'approved', 'rejected'];
        $counts = [];

        foreach ($statuses as $status) {
            $counts[] = (clone $baseQuery)->where('approval_status', $status)->count();
        }

        return [
            'datasets' => [
                [
                    'label' => $activePeriod ? "Periode {$activePeriod->year}" : 'Semua Periode',
                    'data' => $counts,
                ],
            ],
            'labels' => [
                'Draft',
                'Menunggu Validasi',
                'Perlu Perbaikan',
                'Disetujui',
                'Ditolak',
            ],
        ];
    }

    protected function getType(): string
    {
        return 'bar';
    }
}
