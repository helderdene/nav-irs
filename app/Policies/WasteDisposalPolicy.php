<?php

namespace App\Policies;

use App\Models\User;
use App\Models\WasteDisposal;

class WasteDisposalPolicy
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
    public function update(User $user, WasteDisposal $wasteDisposal): bool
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
            && $user->operator_id === $wasteDisposal->operator_id;
    }

    /**
     * Determine whether the user can delete the model.
     */
    public function delete(User $user, WasteDisposal $wasteDisposal): bool
    {
        return $user->hasRole('admin');
    }
}
