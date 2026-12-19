<?php

declare(strict_types=1);

namespace App\Policies;

use App\Models\CampusMeetingMinute;
use Illuminate\Auth\Access\HandlesAuthorization;
use Illuminate\Foundation\Auth\User as AuthUser;

class CampusMeetingMinutePolicy
{
    use HandlesAuthorization;

    public function viewAny(AuthUser $authUser): bool
    {
        return $authUser->can('ViewAny:CampusMeetingMinute');
    }

    public function view(AuthUser $authUser, CampusMeetingMinute $campusMeetingMinute): bool
    {
        return $authUser->can('View:CampusMeetingMinute');
    }

    public function create(AuthUser $authUser): bool
    {
        return $authUser->can('Create:CampusMeetingMinute');
    }

    public function update(AuthUser $authUser, CampusMeetingMinute $campusMeetingMinute): bool
    {
        return $authUser->can('Update:CampusMeetingMinute');
    }

    public function delete(AuthUser $authUser, CampusMeetingMinute $campusMeetingMinute): bool
    {
        return $authUser->can('Delete:CampusMeetingMinute');
    }

    public function deleteAny(AuthUser $authUser): bool
    {
        return $authUser->can('DeleteAny:CampusMeetingMinute');
    }

    public function restore(AuthUser $authUser, CampusMeetingMinute $campusMeetingMinute): bool
    {
        return $authUser->can('Restore:CampusMeetingMinute');
    }

    public function forceDelete(AuthUser $authUser, CampusMeetingMinute $campusMeetingMinute): bool
    {
        return $authUser->can('ForceDelete:CampusMeetingMinute');
    }

    public function forceDeleteAny(AuthUser $authUser): bool
    {
        return $authUser->can('ForceDeleteAny:CampusMeetingMinute');
    }

    public function restoreAny(AuthUser $authUser): bool
    {
        return $authUser->can('RestoreAny:CampusMeetingMinute');
    }

    public function replicate(AuthUser $authUser, CampusMeetingMinute $campusMeetingMinute): bool
    {
        return $authUser->can('Replicate:CampusMeetingMinute');
    }

    public function reorder(AuthUser $authUser): bool
    {
        return $authUser->can('Reorder:CampusMeetingMinute');
    }
}
