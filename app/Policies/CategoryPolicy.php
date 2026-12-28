<?php

namespace App\Policies;

use App\Models\Category;
use App\Models\User;

class CategoryPolicy
{
    private function isUnitAdmin(User $user): bool
    {
        return (bool) $user->is_active
            && in_array($user->role, ['unit_admin', 'admin_unit'], true)
            && $user->location_id !== null;
    }

    public function viewAny(User $user): bool
    {
        return (bool) $user->is_active
            && ($user->isAdmin() || $user->isPetugas() || $this->isUnitAdmin($user));
    }

    public function view(User $user, Category $category): bool
    {
        return $this->viewAny($user);
    }

    public function create(User $user): bool
    {
        return (bool) $user->is_active
            && ($user->isAdmin() || $this->isUnitAdmin($user));
    }

    public function update(User $user, Category $category): bool
    {
        return (bool) $user->is_active
            && ($user->isAdmin() || $this->isUnitAdmin($user));
    }

    public function delete(User $user, Category $category): bool
    {
        return false;
    }

    public function deactivate(User $user, Category $category): bool
    {
        if (! (bool) $user->is_active || (! $user->isAdmin() && ! $this->isUnitAdmin($user))) {
            return false;
        }

        // Tolak penonaktifan jika masih dipakai aset aktif pada periode berjalan
        $inUse = $category->assetRecords()
            ->whereHas('period', fn ($q) => $q->where('status', 'active'))
            ->whereHas('asset', fn ($q) => $q->where('registration_status', 'registered'))
            ->exists();

        return ! $inUse;
    }
}
