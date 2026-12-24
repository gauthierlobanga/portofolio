<?php

declare(strict_types=1);

namespace App\Policies;

use App\Models\UserProjectSubmission;
use Illuminate\Auth\Access\HandlesAuthorization;
use Illuminate\Foundation\Auth\User as AuthUser;

class UserProjectSubmissionPolicy
{
    use HandlesAuthorization;

    public function viewAny(AuthUser $authUser): bool
    {
        return $authUser->can('ViewAny:UserProjectSubmission');
    }

    public function view(AuthUser $authUser, UserProjectSubmission $userProjectSubmission): bool
    {
        return $authUser->can('View:UserProjectSubmission');
    }

    public function create(AuthUser $authUser): bool
    {
        return $authUser->can('Create:UserProjectSubmission');
    }

    public function update(AuthUser $authUser, UserProjectSubmission $userProjectSubmission): bool
    {
        return $authUser->can('Update:UserProjectSubmission');
    }

    public function delete(AuthUser $authUser, UserProjectSubmission $userProjectSubmission): bool
    {
        return $authUser->can('Delete:UserProjectSubmission');
    }

    public function deleteAny(AuthUser $authUser): bool
    {
        return $authUser->can('DeleteAny:UserProjectSubmission');
    }

    public function restore(AuthUser $authUser, UserProjectSubmission $userProjectSubmission): bool
    {
        return $authUser->can('Restore:UserProjectSubmission');
    }

    public function forceDelete(AuthUser $authUser, UserProjectSubmission $userProjectSubmission): bool
    {
        return $authUser->can('ForceDelete:UserProjectSubmission');
    }

    public function forceDeleteAny(AuthUser $authUser): bool
    {
        return $authUser->can('ForceDeleteAny:UserProjectSubmission');
    }

    public function restoreAny(AuthUser $authUser): bool
    {
        return $authUser->can('RestoreAny:UserProjectSubmission');
    }

    public function replicate(AuthUser $authUser, UserProjectSubmission $userProjectSubmission): bool
    {
        return $authUser->can('Replicate:UserProjectSubmission');
    }

    public function reorder(AuthUser $authUser): bool
    {
        return $authUser->can('Reorder:UserProjectSubmission');
    }
}
