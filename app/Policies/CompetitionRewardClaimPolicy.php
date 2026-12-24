<?php

declare(strict_types=1);

namespace App\Policies;

use App\Models\CompetitionRewardClaim;
use Illuminate\Auth\Access\HandlesAuthorization;
use Illuminate\Foundation\Auth\User as AuthUser;

class CompetitionRewardClaimPolicy
{
    use HandlesAuthorization;

    public function viewAny(AuthUser $authUser): bool
    {
        return $authUser->can('ViewAny:CompetitionRewardClaim');
    }

    public function view(AuthUser $authUser, CompetitionRewardClaim $competitionRewardClaim): bool
    {
        return $authUser->can('View:CompetitionRewardClaim');
    }

    public function create(AuthUser $authUser): bool
    {
        return $authUser->can('Create:CompetitionRewardClaim');
    }

    public function update(AuthUser $authUser, CompetitionRewardClaim $competitionRewardClaim): bool
    {
        return $authUser->can('Update:CompetitionRewardClaim');
    }

    public function delete(AuthUser $authUser, CompetitionRewardClaim $competitionRewardClaim): bool
    {
        return $authUser->can('Delete:CompetitionRewardClaim');
    }

    public function deleteAny(AuthUser $authUser): bool
    {
        return $authUser->can('DeleteAny:CompetitionRewardClaim');
    }

    public function restore(AuthUser $authUser, CompetitionRewardClaim $competitionRewardClaim): bool
    {
        return $authUser->can('Restore:CompetitionRewardClaim');
    }

    public function forceDelete(AuthUser $authUser, CompetitionRewardClaim $competitionRewardClaim): bool
    {
        return $authUser->can('ForceDelete:CompetitionRewardClaim');
    }

    public function forceDeleteAny(AuthUser $authUser): bool
    {
        return $authUser->can('ForceDeleteAny:CompetitionRewardClaim');
    }

    public function restoreAny(AuthUser $authUser): bool
    {
        return $authUser->can('RestoreAny:CompetitionRewardClaim');
    }

    public function replicate(AuthUser $authUser, CompetitionRewardClaim $competitionRewardClaim): bool
    {
        return $authUser->can('Replicate:CompetitionRewardClaim');
    }

    public function reorder(AuthUser $authUser): bool
    {
        return $authUser->can('Reorder:CompetitionRewardClaim');
    }
}
