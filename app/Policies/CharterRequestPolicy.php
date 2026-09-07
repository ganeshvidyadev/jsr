<?php

namespace App\Policies;

use App\Enums\Permission;
use App\Models\CharterRequest;
use App\Models\User;

class CharterRequestPolicy
{
    /**
     * Determine whether the user can view any models.
     */
    public function viewAny(User $user): bool
    {
        return $user->can(Permission::ManageCharterRequests->value);
    }

    /**
     * Determine whether the user can view the model.
     */
    public function view(User $user, CharterRequest $charterRequest): bool
    {
        return $user->can(Permission::ManageCharterRequests->value);
    }

    /**
     * Determine whether the user can create models.
     */
    public function create(User $user): bool
    {
        return $user->can(Permission::ManageCharterRequests->value);
    }

    /**
     * Determine whether the user can update the model.
     */
    public function update(User $user, CharterRequest $charterRequest): bool
    {
        return $user->can(Permission::ManageCharterRequests->value);
    }

    /**
     * Determine whether the user can delete the model.
     */
    public function delete(User $user, CharterRequest $charterRequest): bool
    {
        return false;
    }

    /**
     * Determine whether the user can restore the model.
     */
    public function restore(User $user, CharterRequest $charterRequest): bool
    {
        return false;
    }

    /**
     * Determine whether the user can permanently delete the model.
     */
    public function forceDelete(User $user, CharterRequest $charterRequest): bool
    {
        return false;
    }
}
