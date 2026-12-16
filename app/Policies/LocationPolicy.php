<?php

namespace App\Policies;

use App\Models\Location;
use App\Models\User;

class LocationPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->is_active && ($user->isAdmin() || $user->isPetugas());
    }

    public function view(User $user, Location $location): bool
    {
        return $this->viewAny($user);
    }

    public function create(User $user): bool
    {
        return $user->isAdmin();
    }

    public function update(User $user, Location $location): bool
    {
        return $user->isAdmin();
    }

    public function delete(User $user, Location $location): bool
    {
        return false;
    }

    public function deactivate(User $user, Location $location): bool
    {
        if (! $user->isAdmin()) {
            return false;
        }

        // Tolak penonaktifan jika masih digunakan oleh aset aktif pada periode berjalan
        $inUse = $location->assetRecords()
            ->whereHas('period', fn ($q) => $q->where('status', 'active'))
            ->whereHas('asset', fn ($q) => $q->where('registration_status', 'registered'))
            ->exists();

        return ! $inUse;
    }
}
