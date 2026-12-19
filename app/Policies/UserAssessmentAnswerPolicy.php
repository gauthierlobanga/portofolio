<?php

declare(strict_types=1);

namespace App\Policies;

use App\Models\UserAssessmentAnswer;
use Illuminate\Auth\Access\HandlesAuthorization;
use Illuminate\Foundation\Auth\User as AuthUser;

class UserAssessmentAnswerPolicy
{
    use HandlesAuthorization;

    public function viewAny(AuthUser $authUser): bool
    {
        return $authUser->can('ViewAny:UserAssessmentAnswer');
    }

    public function view(AuthUser $authUser, UserAssessmentAnswer $userAssessmentAnswer): bool
    {
        return $authUser->can('View:UserAssessmentAnswer');
    }

    public function create(AuthUser $authUser): bool
    {
        return $authUser->can('Create:UserAssessmentAnswer');
    }

    public function update(AuthUser $authUser, UserAssessmentAnswer $userAssessmentAnswer): bool
    {
        return $authUser->can('Update:UserAssessmentAnswer');
    }

    public function delete(AuthUser $authUser, UserAssessmentAnswer $userAssessmentAnswer): bool
    {
        return $authUser->can('Delete:UserAssessmentAnswer');
    }

    public function deleteAny(AuthUser $authUser): bool
    {
        return $authUser->can('DeleteAny:UserAssessmentAnswer');
    }

    public function restore(AuthUser $authUser, UserAssessmentAnswer $userAssessmentAnswer): bool
    {
        return $authUser->can('Restore:UserAssessmentAnswer');
    }

    public function forceDelete(AuthUser $authUser, UserAssessmentAnswer $userAssessmentAnswer): bool
    {
        return $authUser->can('ForceDelete:UserAssessmentAnswer');
    }

    public function forceDeleteAny(AuthUser $authUser): bool
    {
        return $authUser->can('ForceDeleteAny:UserAssessmentAnswer');
    }

    public function restoreAny(AuthUser $authUser): bool
    {
        return $authUser->can('RestoreAny:UserAssessmentAnswer');
    }

    public function replicate(AuthUser $authUser, UserAssessmentAnswer $userAssessmentAnswer): bool
    {
        return $authUser->can('Replicate:UserAssessmentAnswer');
    }

    public function reorder(AuthUser $authUser): bool
    {
        return $authUser->can('Reorder:UserAssessmentAnswer');
    }
}
