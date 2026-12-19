<?php

declare(strict_types=1);

namespace App\Policies;

use App\Models\FormationRegistration;
use Illuminate\Auth\Access\HandlesAuthorization;
use Illuminate\Foundation\Auth\User as AuthUser;

class FormationRegistrationPolicy
{
    use HandlesAuthorization;

    public function viewAny(AuthUser $authUser): bool
    {
        return $authUser->can('ViewAny:FormationRegistration');
    }

    public function view(AuthUser $authUser, FormationRegistration $formationRegistration): bool
    {
        return $authUser->can('View:FormationRegistration');
    }

    public function create(AuthUser $authUser): bool
    {
        return $authUser->can('Create:FormationRegistration');
    }

    public function update(AuthUser $authUser, FormationRegistration $formationRegistration): bool
    {
        return $authUser->can('Update:FormationRegistration');
    }

    public function delete(AuthUser $authUser, FormationRegistration $formationRegistration): bool
    {
        return $authUser->can('Delete:FormationRegistration');
    }

    public function deleteAny(AuthUser $authUser): bool
    {
        return $authUser->can('DeleteAny:FormationRegistration');
    }

    public function restore(AuthUser $authUser, FormationRegistration $formationRegistration): bool
    {
        return $authUser->can('Restore:FormationRegistration');
    }

    public function forceDelete(AuthUser $authUser, FormationRegistration $formationRegistration): bool
    {
        return $authUser->can('ForceDelete:FormationRegistration');
    }

    public function forceDeleteAny(AuthUser $authUser): bool
    {
        return $authUser->can('ForceDeleteAny:FormationRegistration');
    }

    public function restoreAny(AuthUser $authUser): bool
    {
        return $authUser->can('RestoreAny:FormationRegistration');
    }

    public function replicate(AuthUser $authUser, FormationRegistration $formationRegistration): bool
    {
        return $authUser->can('Replicate:FormationRegistration');
    }

    public function reorder(AuthUser $authUser): bool
    {
        return $authUser->can('Reorder:FormationRegistration');
    }
}
