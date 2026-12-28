<?php

namespace App\Policies;

use App\Models\User;

class UserPolicy
{
    /**
     * Determine whether the user can view the user management list.
     */
    public function viewAny(User $user): bool
    {
        return $user->isAdmin();
    }

    /**
     * Determine whether the user can update another user's role.
     */
    public function updateRole(User $user, User $target): bool
    {
        return $user->isAdmin();
    }
}
