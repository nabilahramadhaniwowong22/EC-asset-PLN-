<?php

namespace App\Policies;

use App\Models\User;

class UserPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->isAdmin();
    }

    public function view(User $user, User $model): bool
    {
        return $user->isAdmin();
    }

    public function create(User $user): bool
    {
        return $user->isAdmin();
    }

    public function update(User $user, User $model): bool
    {
        return $user->isAdmin();
    }

    public function delete(User $user, User $model): bool
    {
        // Akun terkait histori sebaiknya dinonaktifkan, bukan dihapus permanen
        return false;
    }

    public function deactivate(User $user, User $target): bool
    {
        if (! $user->isAdmin()) {
            return false;
        }

        // Cegah menonaktifkan satu-satunya Admin aktif
        if ($target->role === 'admin' && $target->is_active) {
            $activeAdminCount = User::query()
                ->where('role', 'admin')
                ->where('is_active', true)
                ->count();

            if ($activeAdminCount <= 1) {
                return false;
            }
        }

        return true;
    }
}
