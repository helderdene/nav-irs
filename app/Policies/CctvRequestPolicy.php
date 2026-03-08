<?php

namespace App\Policies;

use App\Enums\CctvRequestStatus;
use App\Models\CctvRequest;
use App\Models\User;

class CctvRequestPolicy
{
    /**
     * Determine whether the user can view any models.
     */
    public function viewAny(User $user): bool
    {
        return true;
    }

    /**
     * Determine whether the user can create models.
     */
    public function create(User $user): bool
    {
        if ($user->hasRole('viewer')) {
            return false;
        }

        return true;
    }

    /**
     * Determine whether the user can update the model.
     */
    public function update(User $user, CctvRequest $cctvRequest): bool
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

        $isEditableStatus = in_array($cctvRequest->status, [
            CctvRequestStatus::Open,
            CctvRequestStatus::ForApproval,
        ]);

        $ownsRecord = $user->operator_id !== null
            && $user->operator_id === $cctvRequest->operator_id;

        return $ownsRecord && $isEditableStatus;
    }

    /**
     * Determine whether the user can approve the model.
     */
    public function approve(User $user, CctvRequest $cctvRequest): bool
    {
        if ($user->hasRole('viewer')) {
            return false;
        }

        return $user->hasRole('admin') && $cctvRequest->status === CctvRequestStatus::ForApproval;
    }

    /**
     * Determine whether the user can close the model.
     */
    public function close(User $user, CctvRequest $cctvRequest): bool
    {
        if ($user->hasRole('viewer')) {
            return false;
        }

        if ($user->hasRole('admin')) {
            return true;
        }

        return in_array($cctvRequest->status, [
            CctvRequestStatus::Open,
            CctvRequestStatus::ForApproval,
        ]);
    }

    /**
     * Determine whether the user can delete the model.
     */
    public function delete(User $user, CctvRequest $cctvRequest): bool
    {
        return $user->hasRole('admin');
    }
}
