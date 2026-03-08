<?php

namespace App\Policies;

use App\Models\ElectricalIncident;
use App\Models\User;

class ElectricalIncidentPolicy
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
     *
     * Admin always allowed. Operator always allowed for now
     * (ownership enforcement deferred to Phase 11 per ADMN-06).
     */
    public function update(User $user, ElectricalIncident $electricalIncident): bool
    {
        if ($user->hasRole('admin')) {
            return true;
        }

        return true;
    }
}
