<?php

namespace App\Policies;

use App\Models\AssetRecord;
use App\Models\User;

class AssetRecordPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->is_active && ($user->isAdmin() || $user->isPetugas());
    }

    public function view(User $user, AssetRecord $assetRecord): bool
    {
        return $this->viewAny($user);
    }

    public function create(User $user): bool
    {
        // Snapshot resmi dibuat lewat import atau approval stock opname
        return $user->isAdmin();
    }

    public function update(User $user, AssetRecord $assetRecord): bool
    {
        return $user->isAdmin();
    }

    public function delete(User $user, AssetRecord $assetRecord): bool
    {
        return false;
    }
}
