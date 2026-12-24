<?php

declare(strict_types=1);

namespace App\Policies;

use App\Models\CampusGroup;
use Illuminate\Auth\Access\HandlesAuthorization;
use Illuminate\Foundation\Auth\User as AuthUser;

class CampusGroupPolicy
{
    use HandlesAuthorization;

    public function viewAny(AuthUser $authUser): bool
    {
        return $authUser->can('ViewAny:CampusGroup');
    }

    public function view(AuthUser $authUser, CampusGroup $campusGroup): bool
    {
        return $authUser->can('View:CampusGroup');
    }

    public function create(AuthUser $authUser): bool
    {
        return $authUser->can('Create:CampusGroup');
    }

    public function update(AuthUser $authUser, CampusGroup $campusGroup): bool
    {
        return $authUser->can('Update:CampusGroup');
    }

    public function delete(AuthUser $authUser, CampusGroup $campusGroup): bool
    {
        return $authUser->can('Delete:CampusGroup');
    }

    public function deleteAny(AuthUser $authUser): bool
    {
        return $authUser->can('DeleteAny:CampusGroup');
    }

    public function restore(AuthUser $authUser, CampusGroup $campusGroup): bool
    {
        return $authUser->can('Restore:CampusGroup');
    }

    public function forceDelete(AuthUser $authUser, CampusGroup $campusGroup): bool
    {
        return $authUser->can('ForceDelete:CampusGroup');
    }

    public function forceDeleteAny(AuthUser $authUser): bool
    {
        return $authUser->can('ForceDeleteAny:CampusGroup');
    }

    public function restoreAny(AuthUser $authUser): bool
    {
        return $authUser->can('RestoreAny:CampusGroup');
    }

    public function replicate(AuthUser $authUser, CampusGroup $campusGroup): bool
    {
        return $authUser->can('Replicate:CampusGroup');
    }

    public function reorder(AuthUser $authUser): bool
    {
        return $authUser->can('Reorder:CampusGroup');
    }
}
