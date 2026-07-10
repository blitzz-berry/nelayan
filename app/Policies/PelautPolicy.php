<?php

namespace App\Policies;

use App\Models\Pelaut;
use App\Models\User;

/**
 * Policy hak akses data pelaut (dipakai berdampingan dengan middleware role).
 */
class PelautPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->hasRole(['super_admin', 'operator_pelaut', 'verifikator', 'viewer']);
    }

    public function view(User $user, Pelaut $pelaut): bool
    {
        return $this->viewAny($user);
    }

    public function create(User $user): bool
    {
        return $user->hasRole(['super_admin', 'operator_pelaut']);
    }

    public function update(User $user, Pelaut $pelaut): bool
    {
        // Super admin bebas; operator hanya boleh mengubah data miliknya sendiri.
        if ($user->hasRole('super_admin')) {
            return true;
        }

        return $user->hasRole('operator_pelaut') && $pelaut->user_id === $user->id;
    }

    public function delete(User $user, Pelaut $pelaut): bool
    {
        return $this->update($user, $pelaut);
    }

    public function verify(User $user, Pelaut $pelaut): bool
    {
        return $user->hasRole(['super_admin', 'verifikator']);
    }
}
