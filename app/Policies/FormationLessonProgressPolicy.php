<?php

declare(strict_types=1);

namespace App\Policies;

use App\Models\FormationLessonProgress;
use Illuminate\Auth\Access\HandlesAuthorization;
use Illuminate\Foundation\Auth\User as AuthUser;

class FormationLessonProgressPolicy
{
    use HandlesAuthorization;

    public function viewAny(AuthUser $authUser): bool
    {
        return $authUser->can('ViewAny:FormationLessonProgress');
    }

    public function view(AuthUser $authUser, FormationLessonProgress $formationLessonProgress): bool
    {
        return $authUser->can('View:FormationLessonProgress');
    }

    public function create(AuthUser $authUser): bool
    {
        return $authUser->can('Create:FormationLessonProgress');
    }

    public function update(AuthUser $authUser, FormationLessonProgress $formationLessonProgress): bool
    {
        return $authUser->can('Update:FormationLessonProgress');
    }

    public function delete(AuthUser $authUser, FormationLessonProgress $formationLessonProgress): bool
    {
        return $authUser->can('Delete:FormationLessonProgress');
    }

    public function deleteAny(AuthUser $authUser): bool
    {
        return $authUser->can('DeleteAny:FormationLessonProgress');
    }

    public function restore(AuthUser $authUser, FormationLessonProgress $formationLessonProgress): bool
    {
        return $authUser->can('Restore:FormationLessonProgress');
    }

    public function forceDelete(AuthUser $authUser, FormationLessonProgress $formationLessonProgress): bool
    {
        return $authUser->can('ForceDelete:FormationLessonProgress');
    }

    public function forceDeleteAny(AuthUser $authUser): bool
    {
        return $authUser->can('ForceDeleteAny:FormationLessonProgress');
    }

    public function restoreAny(AuthUser $authUser): bool
    {
        return $authUser->can('RestoreAny:FormationLessonProgress');
    }

    public function replicate(AuthUser $authUser, FormationLessonProgress $formationLessonProgress): bool
    {
        return $authUser->can('Replicate:FormationLessonProgress');
    }

    public function reorder(AuthUser $authUser): bool
    {
        return $authUser->can('Reorder:FormationLessonProgress');
    }
}
