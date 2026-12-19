<?php

declare(strict_types=1);

namespace App\Policies;

use App\Models\UserAssessmentAttempt;
use Illuminate\Auth\Access\HandlesAuthorization;
use Illuminate\Foundation\Auth\User as AuthUser;

class UserAssessmentAttemptPolicy
{
    use HandlesAuthorization;

    public function viewAny(AuthUser $authUser): bool
    {
        return $authUser->can('ViewAny:UserAssessmentAttempt');
    }

    public function view(AuthUser $authUser, UserAssessmentAttempt $userAssessmentAttempt): bool
    {
        return $authUser->can('View:UserAssessmentAttempt');
    }

    public function create(AuthUser $authUser): bool
    {
        return $authUser->can('Create:UserAssessmentAttempt');
    }

    public function update(AuthUser $authUser, UserAssessmentAttempt $userAssessmentAttempt): bool
    {
        return $authUser->can('Update:UserAssessmentAttempt');
    }

    public function delete(AuthUser $authUser, UserAssessmentAttempt $userAssessmentAttempt): bool
    {
        return $authUser->can('Delete:UserAssessmentAttempt');
    }

    public function deleteAny(AuthUser $authUser): bool
    {
        return $authUser->can('DeleteAny:UserAssessmentAttempt');
    }

    public function restore(AuthUser $authUser, UserAssessmentAttempt $userAssessmentAttempt): bool
    {
        return $authUser->can('Restore:UserAssessmentAttempt');
    }

    public function forceDelete(AuthUser $authUser, UserAssessmentAttempt $userAssessmentAttempt): bool
    {
        return $authUser->can('ForceDelete:UserAssessmentAttempt');
    }

    public function forceDeleteAny(AuthUser $authUser): bool
    {
        return $authUser->can('ForceDeleteAny:UserAssessmentAttempt');
    }

    public function restoreAny(AuthUser $authUser): bool
    {
        return $authUser->can('RestoreAny:UserAssessmentAttempt');
    }

    public function replicate(AuthUser $authUser, UserAssessmentAttempt $userAssessmentAttempt): bool
    {
        return $authUser->can('Replicate:UserAssessmentAttempt');
    }

    public function reorder(AuthUser $authUser): bool
    {
        return $authUser->can('Reorder:UserAssessmentAttempt');
    }
}
