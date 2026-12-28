<?php

namespace App\Filament\Support;

use App\Models\Location;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Auth;

class UnitScope
{
    public static function scopedLocationId(?User $user = null): ?int
    {
        /** @var User|null $current */
        $current = $user ?? (Auth::user() instanceof User ? Auth::user() : null);

        if (! $current || ! (bool) $current->is_active) {
            return null;
        }

        if ($current->role === 'admin') {
            return null;
        }

        if (in_array($current->role, ['unit_admin', 'admin_unit'], true) && $current->location_id !== null) {
            return (int) $current->location_id;
        }

        return null;
    }

    public static function locationOptions(bool $includeCode = true, ?User $user = null, bool $onlyScopedUnit = false): array
    {
        $scopedLocationId = $onlyScopedUnit ? self::scopedLocationId($user) : null;

        return Location::query()
            ->where('is_active', true)
            ->when($scopedLocationId !== null, fn (Builder $q): Builder => $q->whereKey($scopedLocationId))
            ->orderBy('code')
            ->get()
            ->mapWithKeys(fn (Location $location): array => [
                $location->id => $includeCode
                    ? "{$location->code} - {$location->name}"
                    : $location->name,
            ])
            ->all();
    }

    public static function defaultLocationId(?User $user = null): ?int
    {
        return self::scopedLocationId($user);
    }

    /**
     * Mode transparan (view-all): tidak membatasi baris tampilan aset per unit.
     */
    public static function applyAssetScope(Builder $query): Builder
    {
        return $query;
    }

    /**
     * Mode transparan (view-all): tidak membatasi baris tampilan stock opname per unit.
     */
    public static function applyStockOpnameScope(Builder $query): Builder
    {
        return $query;
    }

    /**
     * Filter eksplisit ke unit milik user (dipakai untuk preset "Unit Saya" / pelaporan terikat unit).
     */
    public static function applyAssetUnitFilter(Builder $query, ?User $user = null): Builder
    {
        $locationId = self::scopedLocationId($user);

        if (! $locationId) {
            return $query;
        }

        return $query->whereHas('records', function (Builder $q) use ($locationId): void {
            $q->where('location_id', $locationId);
        });
    }

    /**
     * Filter eksplisit ke unit milik user untuk stock opname.
     */
    public static function applyStockOpnameUnitFilter(Builder $query, ?User $user = null): Builder
    {
        $locationId = self::scopedLocationId($user);

        if (! $locationId) {
            return $query;
        }

        return $query->where(function (Builder $q) use ($locationId): void {
            $q->where('location_id', $locationId)
                ->orWhereHas('asset.records', function (Builder $r) use ($locationId): void {
                    $r->where('location_id', $locationId);
                });
        });
    }

    public static function canManageAssetLocation(int|string|null $locationId, ?User $user = null): bool
    {
        /** @var User|null $current */
        $current = $user ?? (Auth::user() instanceof User ? Auth::user() : null);

        if (! $current || ! (bool) $current->is_active) {
            return false;
        }

        if ($current->role === 'admin') {
            return true;
        }

        if (in_array($current->role, ['unit_admin', 'admin_unit'], true) && $current->location_id !== null) {
            return $locationId !== null && (int) $locationId === (int) $current->location_id;
        }

        return false;
    }
}
