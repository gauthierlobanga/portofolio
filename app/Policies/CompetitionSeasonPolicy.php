<?php

declare(strict_types=1);

namespace App\Policies;

use App\Models\CompetitionSeason;
use Illuminate\Auth\Access\HandlesAuthorization;
use Illuminate\Foundation\Auth\User as AuthUser;

class CompetitionSeasonPolicy
{
    use HandlesAuthorization;

    public function viewAny(AuthUser $authUser): bool
    {
        return $authUser->can('ViewAny:CompetitionSeason');
    }

    public function view(AuthUser $authUser, CompetitionSeason $competitionSeason): bool
    {
        return $authUser->can('View:CompetitionSeason');
    }

    public function create(AuthUser $authUser): bool
    {
        return $authUser->can('Create:CompetitionSeason');
    }

    public function update(AuthUser $authUser, CompetitionSeason $competitionSeason): bool
    {
        return $authUser->can('Update:CompetitionSeason');
    }

    public function delete(AuthUser $authUser, CompetitionSeason $competitionSeason): bool
    {
        return $authUser->can('Delete:CompetitionSeason');
    }

    public function deleteAny(AuthUser $authUser): bool
    {
        return $authUser->can('DeleteAny:CompetitionSeason');
    }

    public function restore(AuthUser $authUser, CompetitionSeason $competitionSeason): bool
    {
        return $authUser->can('Restore:CompetitionSeason');
    }

    public function forceDelete(AuthUser $authUser, CompetitionSeason $competitionSeason): bool
    {
        return $authUser->can('ForceDelete:CompetitionSeason');
    }

    public function forceDeleteAny(AuthUser $authUser): bool
    {
        return $authUser->can('ForceDeleteAny:CompetitionSeason');
    }

    public function restoreAny(AuthUser $authUser): bool
    {
        return $authUser->can('RestoreAny:CompetitionSeason');
    }

    public function replicate(AuthUser $authUser, CompetitionSeason $competitionSeason): bool
    {
        return $authUser->can('Replicate:CompetitionSeason');
    }

    public function reorder(AuthUser $authUser): bool
    {
        return $authUser->can('Reorder:CompetitionSeason');
    }
}
