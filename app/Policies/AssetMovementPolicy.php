<?php

namespace App\Policies;

use App\Models\AssetMovement;
use App\Models\User;

class AssetMovementPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->is_active && ($user->isAdmin() || $user->isPetugas());
    }

    public function view(User $user, AssetMovement $assetMovement): bool
    {
        return $this->viewAny($user);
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
