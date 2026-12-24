<?php

declare(strict_types=1);

namespace App\Policies;

use App\Models\ProjectRubric;
use Illuminate\Auth\Access\HandlesAuthorization;
use Illuminate\Foundation\Auth\User as AuthUser;

class ProjectRubricPolicy
{
    use HandlesAuthorization;

    public function viewAny(AuthUser $authUser): bool
    {
        return $authUser->can('ViewAny:ProjectRubric');
    }

    public function view(AuthUser $authUser, ProjectRubric $projectRubric): bool
    {
        return $authUser->can('View:ProjectRubric');
    }

    public function create(AuthUser $authUser): bool
    {
        return $authUser->can('Create:ProjectRubric');
    }

    public function update(AuthUser $authUser, ProjectRubric $projectRubric): bool
    {
        return $authUser->can('Update:ProjectRubric');
    }

    public function delete(AuthUser $authUser, ProjectRubric $projectRubric): bool
    {
        return $authUser->can('Delete:ProjectRubric');
    }

    public function deleteAny(AuthUser $authUser): bool
    {
        return $authUser->can('DeleteAny:ProjectRubric');
    }

    public function restore(AuthUser $authUser, ProjectRubric $projectRubric): bool
    {
        return $authUser->can('Restore:ProjectRubric');
    }

    public function forceDelete(AuthUser $authUser, ProjectRubric $projectRubric): bool
    {
        return $authUser->can('ForceDelete:ProjectRubric');
    }

    public function forceDeleteAny(AuthUser $authUser): bool
    {
        return $authUser->can('ForceDeleteAny:ProjectRubric');
    }

    public function restoreAny(AuthUser $authUser): bool
    {
        return $authUser->can('RestoreAny:ProjectRubric');
    }

    public function replicate(AuthUser $authUser, ProjectRubric $projectRubric): bool
    {
        return $authUser->can('Replicate:ProjectRubric');
    }

    public function reorder(AuthUser $authUser): bool
    {
        return $authUser->can('Reorder:ProjectRubric');
    }
}
