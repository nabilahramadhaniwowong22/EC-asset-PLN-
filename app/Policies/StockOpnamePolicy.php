<?php

namespace App\Policies;

use App\Models\StockOpname;
use App\Models\User;

class StockOpnamePolicy
{
    public function viewAny(User $user): bool
    {
        return $user->is_active && ($user->isAdmin() || $user->isPetugas());
    }

    public function view(User $user, StockOpname $stockOpname): bool
    {
        if (! $user->is_active) {
            return false;
        }

        if ($user->isAdmin()) {
            return true;
        }

        return $stockOpname->inspector_id === $user->id;
    }

    public function create(User $user): bool
    {
        return $user->is_active && ($user->isPetugas() || $user->isAdmin());
    }

    public function update(User $user, StockOpname $stockOpname): bool
    {
        if (! $user->is_active) {
            return false;
        }

        // Pengajuan yang sudah approved tidak boleh diedit
        if ($stockOpname->approval_status === 'approved') {
            return false;
        }

        // Petugas hanya bisa mengubah pengajuan miliknya sendiri yang berstatus revision
        if ($user->isPetugas()) {
            return $stockOpname->inspector_id === $user->id
                && $stockOpname->approval_status === 'revision';
        }

        return false;
    }

    public function validateSubmission(User $user, StockOpname $stockOpname): bool
    {
        return $user->isAdmin() && $stockOpname->approval_status === 'pending';
    }

    public function delete(User $user, StockOpname $stockOpname): bool
    {
        return false;
    }
}
