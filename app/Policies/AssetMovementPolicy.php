<?php

namespace App\Policies;

use App\Models\AssetMovement;
use App\Models\User;

class AssetMovementPolicy
{
    private function isUnitAdmin(User $user): bool
    {
        return in_array($user->role, ['unit_admin', 'admin_unit'], true)
            && $user->location_id !== null;
    }

    public function viewAny(User $user): bool
    {
        return (bool) $user->is_active
            && ($user->isAdmin() || $user->isPetugas() || $this->isUnitAdmin($user));
    }

    public function view(User $user, AssetMovement $assetMovement): bool
    {
        if (! (bool) $user->is_active) {
            return false;
        }

        if ($user->isAdmin() || $user->isPetugas()) {
            return true;
        }

        if ($this->isUnitAdmin($user)) {
            $unitId = (int) $user->location_id;

            return (int) ($assetMovement->from_location_id ?? 0) === $unitId
                || (int) ($assetMovement->to_location_id ?? 0) === $unitId;
        }

        return false;
    }

    public function create(User $user): bool
    {
        return false;
    }

    public function update(User $user, AssetMovement $assetMovement): bool
    {
        return false;
    }

    public function delete(User $user, AssetMovement $assetMovement): bool
    {
        return false;
    }
}
