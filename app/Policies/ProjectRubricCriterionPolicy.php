<?php

declare(strict_types=1);

namespace App\Policies;

use App\Models\ProjectRubricCriterion;
use Illuminate\Auth\Access\HandlesAuthorization;
use Illuminate\Foundation\Auth\User as AuthUser;

class ProjectRubricCriterionPolicy
{
    use HandlesAuthorization;

    public function viewAny(AuthUser $authUser): bool
    {
        return $authUser->can('ViewAny:ProjectRubricCriterion');
    }

    public function view(AuthUser $authUser, ProjectRubricCriterion $projectRubricCriterion): bool
    {
        return $authUser->can('View:ProjectRubricCriterion');
    }

    public function create(AuthUser $authUser): bool
    {
        return $authUser->can('Create:ProjectRubricCriterion');
    }

    public function update(AuthUser $authUser, ProjectRubricCriterion $projectRubricCriterion): bool
    {
        return $authUser->can('Update:ProjectRubricCriterion');
    }

    public function delete(AuthUser $authUser, ProjectRubricCriterion $projectRubricCriterion): bool
    {
        return $authUser->can('Delete:ProjectRubricCriterion');
    }

    public function deleteAny(AuthUser $authUser): bool
    {
        return $authUser->can('DeleteAny:ProjectRubricCriterion');
    }

    public function restore(AuthUser $authUser, ProjectRubricCriterion $projectRubricCriterion): bool
    {
        return $authUser->can('Restore:ProjectRubricCriterion');
    }

    public function forceDelete(AuthUser $authUser, ProjectRubricCriterion $projectRubricCriterion): bool
    {
        return $authUser->can('ForceDelete:ProjectRubricCriterion');
    }

    public function forceDeleteAny(AuthUser $authUser): bool
    {
        return $authUser->can('ForceDeleteAny:ProjectRubricCriterion');
    }

    public function restoreAny(AuthUser $authUser): bool
    {
        return $authUser->can('RestoreAny:ProjectRubricCriterion');
    }

    public function replicate(AuthUser $authUser, ProjectRubricCriterion $projectRubricCriterion): bool
    {
        return $authUser->can('Replicate:ProjectRubricCriterion');
    }

    public function reorder(AuthUser $authUser): bool
    {
        return $authUser->can('Reorder:ProjectRubricCriterion');
    }
}
