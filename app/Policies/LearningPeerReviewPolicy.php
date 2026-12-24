<?php

declare(strict_types=1);

namespace App\Policies;

use App\Models\LearningPeerReview;
use Illuminate\Auth\Access\HandlesAuthorization;
use Illuminate\Foundation\Auth\User as AuthUser;

class LearningPeerReviewPolicy
{
    use HandlesAuthorization;

    public function viewAny(AuthUser $authUser): bool
    {
        return $authUser->can('ViewAny:LearningPeerReview');
    }

    public function view(AuthUser $authUser, LearningPeerReview $learningPeerReview): bool
    {
        return $authUser->can('View:LearningPeerReview');
    }

    public function create(AuthUser $authUser): bool
    {
        return $authUser->can('Create:LearningPeerReview');
    }

    public function update(AuthUser $authUser, LearningPeerReview $learningPeerReview): bool
    {
        return $authUser->can('Update:LearningPeerReview');
    }

    public function delete(AuthUser $authUser, LearningPeerReview $learningPeerReview): bool
    {
        return $authUser->can('Delete:LearningPeerReview');
    }

    public function deleteAny(AuthUser $authUser): bool
    {
        return $authUser->can('DeleteAny:LearningPeerReview');
    }

    public function restore(AuthUser $authUser, LearningPeerReview $learningPeerReview): bool
    {
        return $authUser->can('Restore:LearningPeerReview');
    }

    public function forceDelete(AuthUser $authUser, LearningPeerReview $learningPeerReview): bool
    {
        return $authUser->can('ForceDelete:LearningPeerReview');
    }

    public function forceDeleteAny(AuthUser $authUser): bool
    {
        return $authUser->can('ForceDeleteAny:LearningPeerReview');
    }

    public function restoreAny(AuthUser $authUser): bool
    {
        return $authUser->can('RestoreAny:LearningPeerReview');
    }

    public function replicate(AuthUser $authUser, LearningPeerReview $learningPeerReview): bool
    {
        return $authUser->can('Replicate:LearningPeerReview');
    }

    public function reorder(AuthUser $authUser): bool
    {
        return $authUser->can('Reorder:LearningPeerReview');
    }
}
