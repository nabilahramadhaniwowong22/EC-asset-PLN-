<?php

namespace App\Policies;

use App\Models\Asset;
use App\Models\AssetRecord;
use App\Models\User;

class AssetPolicy
{
    private function isUnitAdmin(User $user): bool
    {
        return in_array($user->role, ['unit_admin', 'admin_unit'], true)
            && $user->location_id !== null;
    }

    private function assetBelongsToUserUnit(User $user, Asset $asset): bool
    {
        if (! $this->isUnitAdmin($user)) {
            return false;
        }

        $asset->loadMissing('records');

        return $asset->records->contains(
            fn (AssetRecord $record): bool => (int) $record->location_id === (int) $user->location_id
        );
    }

    public function viewAny(User $user): bool
    {
        return (bool) $user->is_active
            && ($user->isAdmin() || $user->isPetugas() || $this->isUnitAdmin($user));
    }

    public function view(User $user, Asset $asset): bool
    {
        return (bool) $user->is_active
            && ($user->isAdmin() || $user->isPetugas() || $this->isUnitAdmin($user));
    }

    public function create(User $user): bool
    {
        return (bool) $user->is_active
            && ($user->isAdmin() || $this->isUnitAdmin($user));
    }

    public function update(User $user, Asset $asset): bool
    {
        if (! (bool) $user->is_active) {
            return false;
        }

        if ($user->isAdmin()) {
            return true;
        }

        return $this->assetBelongsToUserUnit($user, $asset);
    }

    public function archive(User $user, Asset $asset): bool
    {
        return (bool) $user->is_active && $user->isAdmin();
    }

    public function delete(User $user, Asset $asset): bool
    {
        return false;
    }
}
