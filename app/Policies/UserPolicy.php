<?php

namespace App\Policies;

use App\Models\User;

class UserPolicy
{
    private function isUnitAdmin(User $user): bool
    {
        return (bool) $user->is_active
            && in_array($user->role, ['unit_admin', 'admin_unit'], true)
            && $user->location_id !== null;
    }

    private function canManageTargetAsUnitAdmin(User $actor, User $target): bool
    {
        if (! $this->isUnitAdmin($actor)) {
            return false;
        }

        if ($target->location_id === null || (int) $target->location_id !== (int) $actor->location_id) {
            return false;
        }

        return $target->role === 'petugas';
    }

    public function viewAny(User $user): bool
    {
        if (! (bool) $user->is_active) {
            return false;
        }

        return $user->isAdmin() || $this->isUnitAdmin($user);
    }

    public function view(User $user, User $model): bool
    {
        if (! (bool) $user->is_active) {
            return false;
        }

        if ($user->isAdmin()) {
            return true;
        }

        return $this->canManageTargetAsUnitAdmin($user, $model);
    }

    public function create(User $user): bool
    {
        if (! (bool) $user->is_active) {
            return false;
        }

        return $user->isAdmin() || $this->isUnitAdmin($user);
    }

    public function update(User $user, User $model): bool
    {
        if (! (bool) $user->is_active) {
            return false;
        }

        if ($user->isAdmin()) {
            return true;
        }

        return $this->canManageTargetAsUnitAdmin($user, $model);
    }

    public function delete(User $user, User $model): bool
    {
        // Akun terkait histori sebaiknya dinonaktifkan, bukan dihapus permanen
        return false;
    }

    public function deactivate(User $user, User $target): bool
    {
        if (! (bool) $user->is_active) {
            return false;
        }

        if ($user->isAdmin()) {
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

        return $this->canManageTargetAsUnitAdmin($user, $target);
    }
}
