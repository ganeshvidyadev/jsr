<?php

namespace App\Policies;

use App\Enums\Permission;
use App\Models\CustomerQuote;
use App\Models\User;

class CustomerQuotePolicy
{
    /**
     * Determine whether the user can view any models.
     */
    public function viewAny(User $user): bool
    {
        return $user->can(Permission::ManageCustomerQuotes->value);
    }

    /**
     * Determine whether the user can view the model.
     */
    public function view(User $user, CustomerQuote $customerQuote): bool
    {
        return $user->can(Permission::ManageCustomerQuotes->value);
    }

    /**
     * Determine whether the user can create models.
     */
    public function create(User $user): bool
    {
        return $user->can(Permission::ManageCustomerQuotes->value);
    }

    /**
     * Determine whether the user can update the model.
     */
    public function update(User $user, CustomerQuote $customerQuote): bool
    {
        return $user->can(Permission::ManageCustomerQuotes->value);
    }

    /**
     * Determine whether the user can delete the model.
     */
    public function delete(User $user, CustomerQuote $customerQuote): bool
    {
        return false;
    }

    /**
     * Determine whether the user can restore the model.
     */
    public function restore(User $user, CustomerQuote $customerQuote): bool
    {
        return false;
    }

    /**
     * Determine whether the user can permanently delete the model.
     */
    public function forceDelete(User $user, CustomerQuote $customerQuote): bool
    {
        return false;
    }
}
