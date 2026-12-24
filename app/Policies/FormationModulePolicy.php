<?php

declare(strict_types=1);

namespace App\Policies;

use App\Models\FormationModule;
use Illuminate\Auth\Access\HandlesAuthorization;
use Illuminate\Foundation\Auth\User as AuthUser;

class FormationModulePolicy
{
    use HandlesAuthorization;

    public function viewAny(AuthUser $authUser): bool
    {
        return $authUser->can('ViewAny:FormationModule');
    }

    public function view(AuthUser $authUser, FormationModule $formationModule): bool
    {
        return $authUser->can('View:FormationModule');
    }

    public function create(AuthUser $authUser): bool
    {
        return $authUser->can('Create:FormationModule');
    }

    public function update(AuthUser $authUser, FormationModule $formationModule): bool
    {
        return $authUser->can('Update:FormationModule');
    }

    public function delete(AuthUser $authUser, FormationModule $formationModule): bool
    {
        return $authUser->can('Delete:FormationModule');
    }

    public function deleteAny(AuthUser $authUser): bool
    {
        return $authUser->can('DeleteAny:FormationModule');
    }

    public function restore(AuthUser $authUser, FormationModule $formationModule): bool
    {
        return $authUser->can('Restore:FormationModule');
    }

    public function forceDelete(AuthUser $authUser, FormationModule $formationModule): bool
    {
        return $authUser->can('ForceDelete:FormationModule');
    }

    public function forceDeleteAny(AuthUser $authUser): bool
    {
        return $authUser->can('ForceDeleteAny:FormationModule');
    }

    public function restoreAny(AuthUser $authUser): bool
    {
        return $authUser->can('RestoreAny:FormationModule');
    }

    public function replicate(AuthUser $authUser, FormationModule $formationModule): bool
    {
        return $authUser->can('Replicate:FormationModule');
    }

    public function reorder(AuthUser $authUser): bool
    {
        return $authUser->can('Reorder:FormationModule');
    }
}
