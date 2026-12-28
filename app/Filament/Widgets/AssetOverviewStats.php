<?php

namespace App\Filament\Widgets;

use App\Filament\Support\UnitScope;
use App\Models\Asset;
use App\Models\AssetRecord;
use App\Models\Period;
use App\Models\StockOpname;
use Filament\Widgets\StatsOverviewWidget as BaseWidget;
use Filament\Widgets\StatsOverviewWidget\Stat;
use Illuminate\Database\Eloquent\Builder;

class AssetOverviewStats extends BaseWidget
{
    protected static ?int $sort = 1;

    protected function getStats(): array
    {
        $activePeriodId = Period::query()
            ->where('status', 'active')
            ->orderByDesc('year')
            ->value('id')
            ?? Period::query()->orderByDesc('year')->value('id');

        $scopedLocationId = UnitScope::scopedLocationId();

        // Mode transparan (view-all): angka utama menampilkan agregat seluruh UPDK Bakaru,
        // dan jika user adalah admin unit, sub-teks menampilkan porsi unitnya sendiri.
        $totalAssetsAll = Asset::query()->count();
        $registeredAll = Asset::query()->where('registration_status', 'registered')->count();
        $pendingAll = Asset::query()->where('registration_status', 'pending')->count();
        $archivedAll = Asset::query()->where('registration_status', 'archived')->count();

        $recordsAllQuery = AssetRecord::query()
            ->when($activePeriodId !== null, fn (Builder $q): Builder => $q->where('period_id', (int) $activePeriodId));

        $totalRecordsAll = (clone $recordsAllQuery)->count();
        $verifiedRecordsAll = (clone $recordsAllQuery)->where('verification_status', 'verified')->count();

        $opnameApprovedAll = StockOpname::query()
            ->when($activePeriodId !== null, fn (Builder $q): Builder => $q->where('period_id', (int) $activePeriodId))
            ->where('approval_status', 'approved')
            ->count();

        $totalAssetsDesc = 'Terdaftar: ' . number_format($registeredAll) . ' | Arsip: ' . number_format($archivedAll);
        $pendingDesc = 'Menunggu pengesahan / temuan';
        $verifiedDesc = 'Dari ' . number_format($totalRecordsAll) . ' record periode aktif';
        $opnameDesc = 'Disetujui pada periode aktif';

        if ($scopedLocationId !== null) {
            $unitAssets = Asset::query()
                ->whereHas('records', fn (Builder $q): Builder => $q->where('location_id', $scopedLocationId))
                ->count();

            $unitPending = Asset::query()
                ->where('registration_status', 'pending')
                ->whereHas('records', fn (Builder $q): Builder => $q->where('location_id', $scopedLocationId))
                ->count();

            $unitRecordsQuery = AssetRecord::query()
                ->when($activePeriodId !== null, fn (Builder $q): Builder => $q->where('period_id', (int) $activePeriodId))
                ->where('location_id', $scopedLocationId);

            $unitTotalRecords = (clone $unitRecordsQuery)->count();
            $unitVerified = (clone $unitRecordsQuery)->where('verification_status', 'verified')->count();

            $unitOpnameApproved = StockOpname::query()
                ->when($activePeriodId !== null, fn (Builder $q): Builder => $q->where('period_id', (int) $activePeriodId))
                ->where('approval_status', 'approved')
                ->where(function (Builder $sub) use ($scopedLocationId): void {
                    $sub->where('location_id', $scopedLocationId)
                        ->orWhereHas('asset.records', fn (Builder $r): Builder => $r->where('location_id', $scopedLocationId));
                })
                ->count();

            $totalAssetsDesc = 'Unit Anda: ' . number_format($unitAssets) . ' | Terdaftar: ' . number_format($registeredAll);
            $pendingDesc = 'Unit Anda: ' . number_format($unitPending) . ' pending';
            $verifiedDesc = 'Unit Anda: ' . number_format($unitVerified) . '/' . number_format($unitTotalRecords) . ' terverifikasi';
            $opnameDesc = 'Unit Anda: ' . number_format($unitOpnameApproved) . ' disetujui';
        }

        return [
            Stat::make('Total Aset', number_format($totalAssetsAll))
                ->description($totalAssetsDesc)
                ->color('primary'),

            Stat::make('Pending / Temuan', number_format($pendingAll))
                ->description($pendingDesc)
                ->color('warning'),

            Stat::make('Terverifikasi (Periode Aktif)', number_format($verifiedRecordsAll))
                ->description($verifiedDesc)
                ->color('success'),

            Stat::make('Stock Opname Disetujui', number_format($opnameApprovedAll))
                ->description($opnameDesc)
                ->color('info'),
        ];
    }
}
