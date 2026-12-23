<?php

namespace App\Policies;

use App\Enums\Permission;
use App\Models\User;

class UserPolicy
{
    /**
     * A manager may delete anyone but themselves.
     */
    public function delete(User $actor, User $user): bool
    {
        return $actor->can(Permission::ManageUsers->value) && $actor->isNot($user);
    }

    /**
     * A manager may change anyone's role but their own.
     */
    public function changeRole(User $actor, User $user): bool
    {
        return $actor->can(Permission::ManageUsers->value) && $actor->isNot($user);
    }
}
