<?php

declare(strict_types=1);

namespace App\Policies;

use App\Models\FormationQuestion;
use Illuminate\Auth\Access\HandlesAuthorization;
use Illuminate\Foundation\Auth\User as AuthUser;

class FormationQuestionPolicy
{
    use HandlesAuthorization;

    public function viewAny(AuthUser $authUser): bool
    {
        return $authUser->can('ViewAny:FormationQuestion');
    }

    public function view(AuthUser $authUser, FormationQuestion $formationQuestion): bool
    {
        return $authUser->can('View:FormationQuestion');
    }

    public function create(AuthUser $authUser): bool
    {
        return $authUser->can('Create:FormationQuestion');
    }

    public function update(AuthUser $authUser, FormationQuestion $formationQuestion): bool
    {
        return $authUser->can('Update:FormationQuestion');
    }

    public function delete(AuthUser $authUser, FormationQuestion $formationQuestion): bool
    {
        return $authUser->can('Delete:FormationQuestion');
    }

    public function deleteAny(AuthUser $authUser): bool
    {
        return $authUser->can('DeleteAny:FormationQuestion');
    }

    public function restore(AuthUser $authUser, FormationQuestion $formationQuestion): bool
    {
        return $authUser->can('Restore:FormationQuestion');
    }

    public function forceDelete(AuthUser $authUser, FormationQuestion $formationQuestion): bool
    {
        return $authUser->can('ForceDelete:FormationQuestion');
    }

    public function forceDeleteAny(AuthUser $authUser): bool
    {
        return $authUser->can('ForceDeleteAny:FormationQuestion');
    }

    public function restoreAny(AuthUser $authUser): bool
    {
        return $authUser->can('RestoreAny:FormationQuestion');
    }

    public function replicate(AuthUser $authUser, FormationQuestion $formationQuestion): bool
    {
        return $authUser->can('Replicate:FormationQuestion');
    }

    public function reorder(AuthUser $authUser): bool
    {
        return $authUser->can('Reorder:FormationQuestion');
    }
}
