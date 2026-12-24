<?php

declare(strict_types=1);

namespace App\Policies;

use App\Models\CompetitionRewardMeeting;
use Illuminate\Auth\Access\HandlesAuthorization;
use Illuminate\Foundation\Auth\User as AuthUser;

class CompetitionRewardMeetingPolicy
{
    use HandlesAuthorization;

    public function viewAny(AuthUser $authUser): bool
    {
        return $authUser->can('ViewAny:CompetitionRewardMeeting');
    }

    public function view(AuthUser $authUser, CompetitionRewardMeeting $competitionRewardMeeting): bool
    {
        return $authUser->can('View:CompetitionRewardMeeting');
    }

    public function create(AuthUser $authUser): bool
    {
        return $authUser->can('Create:CompetitionRewardMeeting');
    }

    public function update(AuthUser $authUser, CompetitionRewardMeeting $competitionRewardMeeting): bool
    {
        return $authUser->can('Update:CompetitionRewardMeeting');
    }

    public function delete(AuthUser $authUser, CompetitionRewardMeeting $competitionRewardMeeting): bool
    {
        return $authUser->can('Delete:CompetitionRewardMeeting');
    }

    public function deleteAny(AuthUser $authUser): bool
    {
        return $authUser->can('DeleteAny:CompetitionRewardMeeting');
    }

    public function restore(AuthUser $authUser, CompetitionRewardMeeting $competitionRewardMeeting): bool
    {
        return $authUser->can('Restore:CompetitionRewardMeeting');
    }

    public function forceDelete(AuthUser $authUser, CompetitionRewardMeeting $competitionRewardMeeting): bool
    {
        return $authUser->can('ForceDelete:CompetitionRewardMeeting');
    }

    public function forceDeleteAny(AuthUser $authUser): bool
    {
        return $authUser->can('ForceDeleteAny:CompetitionRewardMeeting');
    }

    public function restoreAny(AuthUser $authUser): bool
    {
        return $authUser->can('RestoreAny:CompetitionRewardMeeting');
    }

    public function replicate(AuthUser $authUser, CompetitionRewardMeeting $competitionRewardMeeting): bool
    {
        return $authUser->can('Replicate:CompetitionRewardMeeting');
    }

    public function reorder(AuthUser $authUser): bool
    {
        return $authUser->can('Reorder:CompetitionRewardMeeting');
    }
}
