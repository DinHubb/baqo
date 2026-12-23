<?php

namespace App\Policies;

use App\Enums\Permission;
use App\Models\Application;
use App\Models\User;

class ApplicationPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->can(Permission::ViewApplications->value);
    }

    public function view(User $user, Application $application): bool
    {
        return $user->can(Permission::ViewApplications->value);
    }

    public function create(User $user): bool
    {
        return $user->can(Permission::ManageApplications->value);
    }

    /**
     * Edit the details or move to the next stage; a finished application is read-only.
     */
    public function update(User $user, Application $application): bool
    {
        return $user->can(Permission::ManageApplications->value) && ! $application->status->isFinal();
    }

    public function cancel(User $user, Application $application): bool
    {
        return $user->can(Permission::CancelApplications->value) && ! $application->status->isFinal();
    }

    /**
     * Roll a mistaken move back by one stage, including a premature completion.
     */
    public function revert(User $user, Application $application): bool
    {
        return $user->can(Permission::RevertApplications->value) && $application->status->previous() !== null;
    }
}
