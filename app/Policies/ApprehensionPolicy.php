<?php

namespace App\Policies;

use App\Models\Apprehension;
use App\Models\User;

class ApprehensionPolicy
{
    /**
     * Determine whether the user can view any models.
     */
    public function viewAny(User $user): bool
    {
        return true;
    }

    /**
     * Determine whether the user can update the model.
     */
    public function update(User $user, Apprehension $apprehension): bool
    {
        if ($user->hasRole('viewer')) {
            return false;
        }

        if ($user->hasRole('admin')) {
            return true;
        }

        if ($user->hasRole('enforcer')) {
            return false;
        }

        return $user->operator_id !== null
            && $user->operator_id === $apprehension->operator_id;
    }

    /**
     * Determine whether the user can delete the model.
     */
    public function delete(User $user, Apprehension $apprehension): bool
    {
        return $user->hasRole('admin');
    }
}
