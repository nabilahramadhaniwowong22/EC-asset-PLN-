<?php

namespace App\Filament\Widgets;

use App\Models\Asset;
use App\Models\AssetRecord;
use App\Models\Period;
use App\Models\StockOpname;
use Filament\Widgets\StatsOverviewWidget as BaseWidget;
use Filament\Widgets\StatsOverviewWidget\Stat;

class AssetOverviewStats extends BaseWidget
{
    protected static ?int $sort = 1;

    protected function getStats(): array
    {
        $activePeriod = Period::query()->where('status', 'active')->orderByDesc('year')->first()
            ?? Period::query()->orderByDesc('year')->first();

        $totalAssets = Asset::query()->count();
        $registeredAssets = Asset::query()->where('registration_status', 'registered')->count();
        $pendingAssets = Asset::query()->where('registration_status', 'pending')->count();
        $archivedAssets = Asset::query()->where('registration_status', 'archived')->count();

        $periodRecordsCount = $activePeriod
            ? AssetRecord::query()->where('period_id', $activePeriod->id)->count()
            : AssetRecord::query()->count();

        $verifiedCount = $activePeriod
            ? AssetRecord::query()->where('period_id', $activePeriod->id)->where('verification_status', 'verified')->count()
            : AssetRecord::query()->where('verification_status', 'verified')->count();

        $approvedOpnameCount = $activePeriod
            ? StockOpname::query()->where('period_id', $activePeriod->id)->where('approval_status', 'approved')->count()
            : StockOpname::query()->where('approval_status', 'approved')->count();

        $periodLabel = $activePeriod ? "Periode {$activePeriod->year}" : 'Semua Periode';

        return [
            Stat::make('Total Aset Induk', number_format($totalAssets))
                ->description("Terdaftar: {$registeredAssets} | Pending: {$pendingAssets} | Arsip: {$archivedAssets}")
                ->color('primary'),

            Stat::make("Snapshot Aset ({$periodLabel})", number_format($periodRecordsCount))
                ->description("Terverifikasi: {$verifiedCount}")
                ->color('success'),

            Stat::make("Opname Disetujui ({$periodLabel})", number_format($approvedOpnameCount))
                ->description('Hasil pemeriksaan tervalidasi Admin')
                ->color('info'),
        ];
    }
}
