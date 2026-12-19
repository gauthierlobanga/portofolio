<?php

declare(strict_types=1);

namespace App\Policies;

use App\Models\FormationLesson;
use Illuminate\Auth\Access\HandlesAuthorization;
use Illuminate\Foundation\Auth\User as AuthUser;

class FormationLessonPolicy
{
    use HandlesAuthorization;

    public function viewAny(AuthUser $authUser): bool
    {
        return $authUser->can('ViewAny:FormationLesson');
    }

    public function view(AuthUser $authUser, FormationLesson $formationLesson): bool
    {
        return $authUser->can('View:FormationLesson');
    }

    public function create(AuthUser $authUser): bool
    {
        return $authUser->can('Create:FormationLesson');
    }

    public function update(AuthUser $authUser, FormationLesson $formationLesson): bool
    {
        return $authUser->can('Update:FormationLesson');
    }

    public function delete(AuthUser $authUser, FormationLesson $formationLesson): bool
    {
        return $authUser->can('Delete:FormationLesson');
    }

    public function deleteAny(AuthUser $authUser): bool
    {
        return $authUser->can('DeleteAny:FormationLesson');
    }

    public function restore(AuthUser $authUser, FormationLesson $formationLesson): bool
    {
        return $authUser->can('Restore:FormationLesson');
    }

    public function forceDelete(AuthUser $authUser, FormationLesson $formationLesson): bool
    {
        return $authUser->can('ForceDelete:FormationLesson');
    }

    public function forceDeleteAny(AuthUser $authUser): bool
    {
        return $authUser->can('ForceDeleteAny:FormationLesson');
    }

    public function restoreAny(AuthUser $authUser): bool
    {
        return $authUser->can('RestoreAny:FormationLesson');
    }

    public function replicate(AuthUser $authUser, FormationLesson $formationLesson): bool
    {
        return $authUser->can('Replicate:FormationLesson');
    }

    public function reorder(AuthUser $authUser): bool
    {
        return $authUser->can('Reorder:FormationLesson');
    }
}
