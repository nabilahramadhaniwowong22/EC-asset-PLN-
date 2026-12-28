<?php

namespace App\Policies;

use App\Models\Period;
use App\Models\User;

class PeriodPolicy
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

    public function view(User $user, Period $period): bool
    {
        return $this->viewAny($user);
    }

    public function create(User $user): bool
    {
        return (bool) $user->is_active
            && ($user->isAdmin() || $this->isUnitAdmin($user));
    }

    public function update(User $user, Period $period): bool
    {
        if (! (bool) $user->is_active || (! $user->isAdmin() && ! $this->isUnitAdmin($user))) {
            return false;
        }

        // Periode reference atau closed bersifat read-only
        return ! in_array($period->status, ['reference', 'closed'], true);
    }

    public function delete(User $user, Period $period): bool
    {
        return false;
    }

    public function activate(User $user, Period $period): bool
    {
        return (bool) $user->is_active && $user->isAdmin() && $period->status !== 'reference';
    }

    public function close(User $user, Period $period): bool
    {
        if (! (bool) $user->is_active || ! $user->isAdmin() || $period->status !== 'active') {
            return false;
        }

        // Cegah penutupan jika masih ada pengajuan pending atau revision
        $hasUnresolved = $period->stockOpnames()
            ->whereIn('approval_status', ['pending', 'revision'])
            ->exists();

        return ! $hasUnresolved;
    }
}
