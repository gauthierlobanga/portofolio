<?php

declare(strict_types=1);

namespace App\Policies;

use App\Models\CampusMeeting;
use Illuminate\Auth\Access\HandlesAuthorization;
use Illuminate\Foundation\Auth\User as AuthUser;

class CampusMeetingPolicy
{
    use HandlesAuthorization;

    public function viewAny(AuthUser $authUser): bool
    {
        return $authUser->can('ViewAny:CampusMeeting');
    }

    public function view(AuthUser $authUser, CampusMeeting $campusMeeting): bool
    {
        return $authUser->can('View:CampusMeeting');
    }

    public function create(AuthUser $authUser): bool
    {
        return $authUser->can('Create:CampusMeeting');
    }

    public function update(AuthUser $authUser, CampusMeeting $campusMeeting): bool
    {
        return $authUser->can('Update:CampusMeeting');
    }

    public function delete(AuthUser $authUser, CampusMeeting $campusMeeting): bool
    {
        return $authUser->can('Delete:CampusMeeting');
    }

    public function deleteAny(AuthUser $authUser): bool
    {
        return $authUser->can('DeleteAny:CampusMeeting');
    }

    public function restore(AuthUser $authUser, CampusMeeting $campusMeeting): bool
    {
        return $authUser->can('Restore:CampusMeeting');
    }

    public function forceDelete(AuthUser $authUser, CampusMeeting $campusMeeting): bool
    {
        return $authUser->can('ForceDelete:CampusMeeting');
    }

    public function forceDeleteAny(AuthUser $authUser): bool
    {
        return $authUser->can('ForceDeleteAny:CampusMeeting');
    }

    public function restoreAny(AuthUser $authUser): bool
    {
        return $authUser->can('RestoreAny:CampusMeeting');
    }

    public function replicate(AuthUser $authUser, CampusMeeting $campusMeeting): bool
    {
        return $authUser->can('Replicate:CampusMeeting');
    }

    public function reorder(AuthUser $authUser): bool
    {
        return $authUser->can('Reorder:CampusMeeting');
    }
}
