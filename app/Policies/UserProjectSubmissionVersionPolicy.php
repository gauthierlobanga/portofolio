<?php

declare(strict_types=1);

namespace App\Policies;

use App\Models\UserProjectSubmissionVersion;
use Illuminate\Auth\Access\HandlesAuthorization;
use Illuminate\Foundation\Auth\User as AuthUser;

class UserProjectSubmissionVersionPolicy
{
    use HandlesAuthorization;

    public function viewAny(AuthUser $authUser): bool
    {
        return $authUser->can('ViewAny:UserProjectSubmissionVersion');
    }

    public function view(AuthUser $authUser, UserProjectSubmissionVersion $userProjectSubmissionVersion): bool
    {
        return $authUser->can('View:UserProjectSubmissionVersion');
    }

    public function create(AuthUser $authUser): bool
    {
        return $authUser->can('Create:UserProjectSubmissionVersion');
    }

    public function update(AuthUser $authUser, UserProjectSubmissionVersion $userProjectSubmissionVersion): bool
    {
        return $authUser->can('Update:UserProjectSubmissionVersion');
    }

    public function delete(AuthUser $authUser, UserProjectSubmissionVersion $userProjectSubmissionVersion): bool
    {
        return $authUser->can('Delete:UserProjectSubmissionVersion');
    }

    public function deleteAny(AuthUser $authUser): bool
    {
        return $authUser->can('DeleteAny:UserProjectSubmissionVersion');
    }

    public function restore(AuthUser $authUser, UserProjectSubmissionVersion $userProjectSubmissionVersion): bool
    {
        return $authUser->can('Restore:UserProjectSubmissionVersion');
    }

    public function forceDelete(AuthUser $authUser, UserProjectSubmissionVersion $userProjectSubmissionVersion): bool
    {
        return $authUser->can('ForceDelete:UserProjectSubmissionVersion');
    }

    public function forceDeleteAny(AuthUser $authUser): bool
    {
        return $authUser->can('ForceDeleteAny:UserProjectSubmissionVersion');
    }

    public function restoreAny(AuthUser $authUser): bool
    {
        return $authUser->can('RestoreAny:UserProjectSubmissionVersion');
    }

    public function replicate(AuthUser $authUser, UserProjectSubmissionVersion $userProjectSubmissionVersion): bool
    {
        return $authUser->can('Replicate:UserProjectSubmissionVersion');
    }

    public function reorder(AuthUser $authUser): bool
    {
        return $authUser->can('Reorder:UserProjectSubmissionVersion');
    }
}
