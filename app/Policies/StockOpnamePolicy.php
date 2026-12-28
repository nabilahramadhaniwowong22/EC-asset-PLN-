<?php

namespace App\Policies;

use App\Models\StockOpname;
use App\Models\User;

class StockOpnamePolicy
{
    private function isUnitAdmin(User $user): bool
    {
        return in_array($user->role, ['unit_admin', 'admin_unit'], true)
            && $user->location_id !== null;
    }

    private function opnameBelongsToUserUnit(User $user, StockOpname $stockOpname): bool
    {
        if (! $this->isUnitAdmin($user)) {
            return false;
        }

        $unitId = (int) $user->location_id;

        if ($stockOpname->location_id !== null && (int) $stockOpname->location_id === $unitId) {
            return true;
        }

        $stockOpname->loadMissing('assetRecord');

        return (int) ($stockOpname->assetRecord?->location_id ?? 0) === $unitId;
    }

    public function viewAny(User $user): bool
    {
        return (bool) $user->is_active
            && ($user->isAdmin() || $user->isPetugas() || $this->isUnitAdmin($user));
    }

    public function view(User $user, StockOpname $stockOpname): bool
    {
        return (bool) $user->is_active
            && ($user->isAdmin() || $user->isPetugas() || $this->isUnitAdmin($user));
    }

    public function create(User $user): bool
    {
        return (bool) $user->is_active
            && ($user->isPetugas() || $user->isAdmin() || $this->isUnitAdmin($user));
    }

    public function update(User $user, StockOpname $stockOpname): bool
    {
        if (! (bool) $user->is_active) {
            return false;
        }

        if ($user->isAdmin()) {
            return true;
        }

        if ($this->isUnitAdmin($user)) {
            return $this->opnameBelongsToUserUnit($user, $stockOpname);
        }

        // Pengajuan yang sudah approved tidak boleh diedit oleh petugas
        if ($stockOpname->approval_status === 'approved') {
            return false;
        }

        // Petugas hanya bisa mengubah pengajuan miliknya sendiri yang berstatus revision
        if ($user->isPetugas()) {
            return $stockOpname->inspector_id === $user->id
                && $stockOpname->approval_status === 'revision';
        }

        return false;
    }

    public function validateSubmission(User $user, StockOpname $stockOpname): bool
    {
        if (! (bool) $user->is_active || $stockOpname->approval_status !== 'pending') {
            return false;
        }

        if ($user->isAdmin()) {
            return true;
        }

        return $this->opnameBelongsToUserUnit($user, $stockOpname);
    }

    public function delete(User $user, StockOpname $stockOpname): bool
    {
        return false;
    }
}
