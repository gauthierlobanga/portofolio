<?php

declare(strict_types=1);

namespace App\Policies;

use App\Models\TrainerAvailability;
use Illuminate\Auth\Access\HandlesAuthorization;
use Illuminate\Foundation\Auth\User as AuthUser;

class TrainerAvailabilityPolicy
{
    use HandlesAuthorization;

    public function viewAny(AuthUser $authUser): bool
    {
        return $authUser->can('ViewAny:TrainerAvailability');
    }

    public function view(AuthUser $authUser, TrainerAvailability $trainerAvailability): bool
    {
        return $authUser->can('View:TrainerAvailability');
    }

    public function create(AuthUser $authUser): bool
    {
        return $authUser->can('Create:TrainerAvailability');
    }

    public function update(AuthUser $authUser, TrainerAvailability $trainerAvailability): bool
    {
        return $authUser->can('Update:TrainerAvailability');
    }

    public function delete(AuthUser $authUser, TrainerAvailability $trainerAvailability): bool
    {
        return $authUser->can('Delete:TrainerAvailability');
    }

    public function deleteAny(AuthUser $authUser): bool
    {
        return $authUser->can('DeleteAny:TrainerAvailability');
    }

    public function restore(AuthUser $authUser, TrainerAvailability $trainerAvailability): bool
    {
        return $authUser->can('Restore:TrainerAvailability');
    }

    public function forceDelete(AuthUser $authUser, TrainerAvailability $trainerAvailability): bool
    {
        return $authUser->can('ForceDelete:TrainerAvailability');
    }

    public function forceDeleteAny(AuthUser $authUser): bool
    {
        return $authUser->can('ForceDeleteAny:TrainerAvailability');
    }

    public function restoreAny(AuthUser $authUser): bool
    {
        return $authUser->can('RestoreAny:TrainerAvailability');
    }

    public function replicate(AuthUser $authUser, TrainerAvailability $trainerAvailability): bool
    {
        return $authUser->can('Replicate:TrainerAvailability');
    }

    public function reorder(AuthUser $authUser): bool
    {
        return $authUser->can('Reorder:TrainerAvailability');
    }
}
