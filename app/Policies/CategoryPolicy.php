<?php

namespace App\Policies;

use App\Models\Category;
use App\Models\User;

class CategoryPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->is_active && ($user->isAdmin() || $user->isPetugas());
    }

    public function view(User $user, Category $category): bool
    {
        return $this->viewAny($user);
    }

    public function create(User $user): bool
    {
        return $user->isAdmin();
    }

    public function update(User $user, Category $category): bool
    {
        return $user->isAdmin();
    }

    public function delete(User $user, Category $category): bool
    {
        return false;
    }

    public function deactivate(User $user, Category $category): bool
    {
        if (! $user->isAdmin()) {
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
