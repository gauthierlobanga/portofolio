<?php

declare(strict_types=1);

namespace App\Policies;

use App\Models\CompetitionReviewRequest;
use Illuminate\Auth\Access\HandlesAuthorization;
use Illuminate\Foundation\Auth\User as AuthUser;

class CompetitionReviewRequestPolicy
{
    use HandlesAuthorization;

    public function viewAny(AuthUser $authUser): bool
    {
        return $authUser->can('ViewAny:CompetitionReviewRequest');
    }

    public function view(AuthUser $authUser, CompetitionReviewRequest $competitionReviewRequest): bool
    {
        return $authUser->can('View:CompetitionReviewRequest');
    }

    public function create(AuthUser $authUser): bool
    {
        return $authUser->can('Create:CompetitionReviewRequest');
    }

    public function update(AuthUser $authUser, CompetitionReviewRequest $competitionReviewRequest): bool
    {
        return $authUser->can('Update:CompetitionReviewRequest');
    }

    public function delete(AuthUser $authUser, CompetitionReviewRequest $competitionReviewRequest): bool
    {
        return $authUser->can('Delete:CompetitionReviewRequest');
    }

    public function deleteAny(AuthUser $authUser): bool
    {
        return $authUser->can('DeleteAny:CompetitionReviewRequest');
    }

    public function restore(AuthUser $authUser, CompetitionReviewRequest $competitionReviewRequest): bool
    {
        return $authUser->can('Restore:CompetitionReviewRequest');
    }

    public function forceDelete(AuthUser $authUser, CompetitionReviewRequest $competitionReviewRequest): bool
    {
        return $authUser->can('ForceDelete:CompetitionReviewRequest');
    }

    public function forceDeleteAny(AuthUser $authUser): bool
    {
        return $authUser->can('ForceDeleteAny:CompetitionReviewRequest');
    }

    public function restoreAny(AuthUser $authUser): bool
    {
        return $authUser->can('RestoreAny:CompetitionReviewRequest');
    }

    public function replicate(AuthUser $authUser, CompetitionReviewRequest $competitionReviewRequest): bool
    {
        return $authUser->can('Replicate:CompetitionReviewRequest');
    }

    public function reorder(AuthUser $authUser): bool
    {
        return $authUser->can('Reorder:CompetitionReviewRequest');
    }
}
