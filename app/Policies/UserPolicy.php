<?php

namespace App\Policies;

use App\Models\Permission;
use App\Models\User;

class UserPolicy
{
    /**
     * Browse the user directory.
     */
    public function viewAny(User $user): bool
    {
        return $user->hasPermission(Permission::USERS_VIEW);
    }

    /**
     * Create a user.
     */
    public function create(User $user): bool
    {
        return $user->hasPermission(Permission::USERS_CREATE);
    }

    /**
     * Edit a user.
     */
    public function update(User $user, User $target): bool
    {
        return $user->hasPermission(Permission::USERS_UPDATE);
    }

    /**
     * Delete a user — never your own account, since that would log you out
     * mid-request and could remove the last remaining administrator.
     */
    public function delete(User $user, User $target): bool
    {
        return $user->hasPermission(Permission::USERS_DELETE) && ! $user->is($target);
    }
}
