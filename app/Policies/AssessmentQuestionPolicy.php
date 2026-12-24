<?php

declare(strict_types=1);

namespace App\Policies;

use App\Models\AssessmentQuestion;
use Illuminate\Auth\Access\HandlesAuthorization;
use Illuminate\Foundation\Auth\User as AuthUser;

class AssessmentQuestionPolicy
{
    use HandlesAuthorization;

    public function viewAny(AuthUser $authUser): bool
    {
        return $authUser->can('ViewAny:AssessmentQuestion');
    }

    public function view(AuthUser $authUser, AssessmentQuestion $assessmentQuestion): bool
    {
        return $authUser->can('View:AssessmentQuestion');
    }

    public function create(AuthUser $authUser): bool
    {
        return $authUser->can('Create:AssessmentQuestion');
    }

    public function update(AuthUser $authUser, AssessmentQuestion $assessmentQuestion): bool
    {
        return $authUser->can('Update:AssessmentQuestion');
    }

    public function delete(AuthUser $authUser, AssessmentQuestion $assessmentQuestion): bool
    {
        return $authUser->can('Delete:AssessmentQuestion');
    }

    public function deleteAny(AuthUser $authUser): bool
    {
        return $authUser->can('DeleteAny:AssessmentQuestion');
    }

    public function restore(AuthUser $authUser, AssessmentQuestion $assessmentQuestion): bool
    {
        return $authUser->can('Restore:AssessmentQuestion');
    }

    public function forceDelete(AuthUser $authUser, AssessmentQuestion $assessmentQuestion): bool
    {
        return $authUser->can('ForceDelete:AssessmentQuestion');
    }

    public function forceDeleteAny(AuthUser $authUser): bool
    {
        return $authUser->can('ForceDeleteAny:AssessmentQuestion');
    }

    public function restoreAny(AuthUser $authUser): bool
    {
        return $authUser->can('RestoreAny:AssessmentQuestion');
    }

    public function replicate(AuthUser $authUser, AssessmentQuestion $assessmentQuestion): bool
    {
        return $authUser->can('Replicate:AssessmentQuestion');
    }

    public function reorder(AuthUser $authUser): bool
    {
        return $authUser->can('Reorder:AssessmentQuestion');
    }
}
