<?php

namespace App\Policies;

use App\Models\User;
use App\Functions\PermissionFunctions;

class UserPolicy
{
    /**
     * Admin have full access
     */
    public function before(User $user): bool|null
    {
        if ($user->role == 'admin') return true;

        return null;
    }


    /**
     * Determine whether the user can have access to see accounts area.
     */
    public function view(User $user): bool
    {
        return PermissionFunctions::check_permission($user, 'view_users');
    }

    /**
     * Determine whether the user can create accounts.
     */
    public function create(User $user): bool
    {
        // Chech other permissions
        if (! PermissionFunctions::check_permission($user, 'view_users')) return false;

        return PermissionFunctions::check_permission($user, 'create_users');
    }

    /**
     * Determine whether the user can update accounts.
     */
    public function update(User $user): bool
    {
        // Chech other permissions
        if (! PermissionFunctions::check_permission($user, 'view_users')) return false;

        return PermissionFunctions::check_permission($user, 'update_users');
    }

    /**
     * Determine whether the user can delete accounts.
     */
    public function delete(User $user): bool
    {
        // Chech other permissions
        if (! PermissionFunctions::check_permission($user, 'view_users')) return false;

        return PermissionFunctions::check_permission($user, 'delete_users');
    }
}
