<?php

declare(strict_types=1);

namespace App\Policies;

use App\Models\UserProjectSubmissionReview;
use Illuminate\Auth\Access\HandlesAuthorization;
use Illuminate\Foundation\Auth\User as AuthUser;

class UserProjectSubmissionReviewPolicy
{
    use HandlesAuthorization;

    public function viewAny(AuthUser $authUser): bool
    {
        return $authUser->can('ViewAny:UserProjectSubmissionReview');
    }

    public function view(AuthUser $authUser, UserProjectSubmissionReview $userProjectSubmissionReview): bool
    {
        return $authUser->can('View:UserProjectSubmissionReview');
    }

    public function create(AuthUser $authUser): bool
    {
        return $authUser->can('Create:UserProjectSubmissionReview');
    }

    public function update(AuthUser $authUser, UserProjectSubmissionReview $userProjectSubmissionReview): bool
    {
        return $authUser->can('Update:UserProjectSubmissionReview');
    }

    public function delete(AuthUser $authUser, UserProjectSubmissionReview $userProjectSubmissionReview): bool
    {
        return $authUser->can('Delete:UserProjectSubmissionReview');
    }

    public function deleteAny(AuthUser $authUser): bool
    {
        return $authUser->can('DeleteAny:UserProjectSubmissionReview');
    }

    public function restore(AuthUser $authUser, UserProjectSubmissionReview $userProjectSubmissionReview): bool
    {
        return $authUser->can('Restore:UserProjectSubmissionReview');
    }

    public function forceDelete(AuthUser $authUser, UserProjectSubmissionReview $userProjectSubmissionReview): bool
    {
        return $authUser->can('ForceDelete:UserProjectSubmissionReview');
    }

    public function forceDeleteAny(AuthUser $authUser): bool
    {
        return $authUser->can('ForceDeleteAny:UserProjectSubmissionReview');
    }

    public function restoreAny(AuthUser $authUser): bool
    {
        return $authUser->can('RestoreAny:UserProjectSubmissionReview');
    }

    public function replicate(AuthUser $authUser, UserProjectSubmissionReview $userProjectSubmissionReview): bool
    {
        return $authUser->can('Replicate:UserProjectSubmissionReview');
    }

    public function reorder(AuthUser $authUser): bool
    {
        return $authUser->can('Reorder:UserProjectSubmissionReview');
    }
}
