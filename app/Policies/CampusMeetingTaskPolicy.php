<?php

declare(strict_types=1);

namespace App\Policies;

use App\Models\CampusMeetingTask;
use Illuminate\Auth\Access\HandlesAuthorization;
use Illuminate\Foundation\Auth\User as AuthUser;

class CampusMeetingTaskPolicy
{
    use HandlesAuthorization;

    public function viewAny(AuthUser $authUser): bool
    {
        return $authUser->can('ViewAny:CampusMeetingTask');
    }

    public function view(AuthUser $authUser, CampusMeetingTask $campusMeetingTask): bool
    {
        return $authUser->can('View:CampusMeetingTask');
    }

    public function create(AuthUser $authUser): bool
    {
        return $authUser->can('Create:CampusMeetingTask');
    }

    public function update(AuthUser $authUser, CampusMeetingTask $campusMeetingTask): bool
    {
        return $authUser->can('Update:CampusMeetingTask');
    }

    public function delete(AuthUser $authUser, CampusMeetingTask $campusMeetingTask): bool
    {
        return $authUser->can('Delete:CampusMeetingTask');
    }

    public function deleteAny(AuthUser $authUser): bool
    {
        return $authUser->can('DeleteAny:CampusMeetingTask');
    }

    public function restore(AuthUser $authUser, CampusMeetingTask $campusMeetingTask): bool
    {
        return $authUser->can('Restore:CampusMeetingTask');
    }

    public function forceDelete(AuthUser $authUser, CampusMeetingTask $campusMeetingTask): bool
    {
        return $authUser->can('ForceDelete:CampusMeetingTask');
    }

    public function forceDeleteAny(AuthUser $authUser): bool
    {
        return $authUser->can('ForceDeleteAny:CampusMeetingTask');
    }

    public function restoreAny(AuthUser $authUser): bool
    {
        return $authUser->can('RestoreAny:CampusMeetingTask');
    }

    public function replicate(AuthUser $authUser, CampusMeetingTask $campusMeetingTask): bool
    {
        return $authUser->can('Replicate:CampusMeetingTask');
    }

    public function reorder(AuthUser $authUser): bool
    {
        return $authUser->can('Reorder:CampusMeetingTask');
    }
}
