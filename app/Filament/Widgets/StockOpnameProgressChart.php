<?php

namespace App\Filament\Widgets;

use App\Filament\Support\UnitScope;
use App\Models\Period;
use App\Models\StockOpname;
use Filament\Widgets\ChartWidget;
use Illuminate\Database\Eloquent\Builder;

class StockOpnameProgressChart extends ChartWidget
{
    protected static ?string $heading = 'Progres Validasi Stock Opname';

    protected static ?int $sort = 3;

    protected function getData(): array
    {
        $activePeriodId = Period::query()
            ->where('status', 'active')
            ->orderByDesc('year')
            ->value('id')
            ?? Period::query()->orderByDesc('year')->value('id');

        $scopedLocationId = UnitScope::scopedLocationId();

        $baseQuery = StockOpname::query()
            ->when($activePeriodId !== null, fn (Builder$q): Builder => $q->where('period_id', (int)$activePeriodId))
            ->when($scopedLocationId !== null, function (Builder$q) use ($scopedLocationId): void {$q->where(function (Builder $sub) use ($scopedLocationId): void {
                    $sub->where('location_id',$scopedLocationId)
                        ->orWhereHas('asset.records', fn (Builder $r): Builder => $r->where('location_id',$scopedLocationId));
                });
            });

        $statuses = [
            'draft' => 'Draft',
            'pending' => 'Menunggu Validasi',
            'revision' => 'Perlu Perbaikan',
            'approved' => 'Disetujui',
            'rejected' => 'Ditolak',
        ];

        $counts = [];
        foreach (array_keys($statuses) as $status) {$counts[] = (clone $baseQuery)->where('approval_status',$status)->count();
        }

        return [
            'datasets' => [
                [
                    'label' => 'Jumlah Data',
                    'data' => $counts,
                    'backgroundColor' => [
                        '#94a3b8',
                        '#f59e0b',
                        '#0ea5e9',
                        '#10b981',
                        '#ef4444',
                    ],
                ],
            ],
            'labels' => array_values($statuses),
        ];
    }

    protected function getType(): string
    {
        return 'bar';
    }
}
