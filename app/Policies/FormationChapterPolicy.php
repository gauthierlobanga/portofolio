<?php

declare(strict_types=1);

namespace App\Policies;

use App\Models\FormationChapter;
use Illuminate\Auth\Access\HandlesAuthorization;
use Illuminate\Foundation\Auth\User as AuthUser;

class FormationChapterPolicy
{
    use HandlesAuthorization;

    public function viewAny(AuthUser $authUser): bool
    {
        return $authUser->can('ViewAny:FormationChapter');
    }

    public function view(AuthUser $authUser, FormationChapter $formationChapter): bool
    {
        return $authUser->can('View:FormationChapter');
    }

    public function create(AuthUser $authUser): bool
    {
        return $authUser->can('Create:FormationChapter');
    }

    public function update(AuthUser $authUser, FormationChapter $formationChapter): bool
    {
        return $authUser->can('Update:FormationChapter');
    }

    public function delete(AuthUser $authUser, FormationChapter $formationChapter): bool
    {
        return $authUser->can('Delete:FormationChapter');
    }

    public function deleteAny(AuthUser $authUser): bool
    {
        return $authUser->can('DeleteAny:FormationChapter');
    }

    public function restore(AuthUser $authUser, FormationChapter $formationChapter): bool
    {
        return $authUser->can('Restore:FormationChapter');
    }

    public function forceDelete(AuthUser $authUser, FormationChapter $formationChapter): bool
    {
        return $authUser->can('ForceDelete:FormationChapter');
    }

    public function forceDeleteAny(AuthUser $authUser): bool
    {
        return $authUser->can('ForceDeleteAny:FormationChapter');
    }

    public function restoreAny(AuthUser $authUser): bool
    {
        return $authUser->can('RestoreAny:FormationChapter');
    }

    public function replicate(AuthUser $authUser, FormationChapter $formationChapter): bool
    {
        return $authUser->can('Replicate:FormationChapter');
    }

    public function reorder(AuthUser $authUser): bool
    {
        return $authUser->can('Reorder:FormationChapter');
    }
}
