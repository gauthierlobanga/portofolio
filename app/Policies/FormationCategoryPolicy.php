<?php

declare(strict_types=1);

namespace App\Policies;

use App\Models\FormationCategory;
use Illuminate\Auth\Access\HandlesAuthorization;
use Illuminate\Foundation\Auth\User as AuthUser;

class FormationCategoryPolicy
{
    use HandlesAuthorization;

    public function viewAny(AuthUser $authUser): bool
    {
        return $authUser->can('ViewAny:FormationCategory');
    }

    public function view(AuthUser $authUser, FormationCategory $formationCategory): bool
    {
        return $authUser->can('View:FormationCategory');
    }

    public function create(AuthUser $authUser): bool
    {
        return $authUser->can('Create:FormationCategory');
    }

    public function update(AuthUser $authUser, FormationCategory $formationCategory): bool
    {
        return $authUser->can('Update:FormationCategory');
    }

    public function delete(AuthUser $authUser, FormationCategory $formationCategory): bool
    {
        return $authUser->can('Delete:FormationCategory');
    }

    public function deleteAny(AuthUser $authUser): bool
    {
        return $authUser->can('DeleteAny:FormationCategory');
    }

    public function restore(AuthUser $authUser, FormationCategory $formationCategory): bool
    {
        return $authUser->can('Restore:FormationCategory');
    }

    public function forceDelete(AuthUser $authUser, FormationCategory $formationCategory): bool
    {
        return $authUser->can('ForceDelete:FormationCategory');
    }

    public function forceDeleteAny(AuthUser $authUser): bool
    {
        return $authUser->can('ForceDeleteAny:FormationCategory');
    }

    public function restoreAny(AuthUser $authUser): bool
    {
        return $authUser->can('RestoreAny:FormationCategory');
    }

    public function replicate(AuthUser $authUser, FormationCategory $formationCategory): bool
    {
        return $authUser->can('Replicate:FormationCategory');
    }

    public function reorder(AuthUser $authUser): bool
    {
        return $authUser->can('Reorder:FormationCategory');
    }
}
