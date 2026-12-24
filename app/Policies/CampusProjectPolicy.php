<?php

declare(strict_types=1);

namespace App\Policies;

use App\Models\CampusProject;
use Illuminate\Auth\Access\HandlesAuthorization;
use Illuminate\Foundation\Auth\User as AuthUser;

class CampusProjectPolicy
{
    use HandlesAuthorization;

    public function viewAny(AuthUser $authUser): bool
    {
        return $authUser->can('ViewAny:CampusProject');
    }

    public function view(AuthUser $authUser, CampusProject $campusProject): bool
    {
        return $authUser->can('View:CampusProject');
    }

    public function create(AuthUser $authUser): bool
    {
        return $authUser->can('Create:CampusProject');
    }

    public function update(AuthUser $authUser, CampusProject $campusProject): bool
    {
        return $authUser->can('Update:CampusProject');
    }

    public function delete(AuthUser $authUser, CampusProject $campusProject): bool
    {
        return $authUser->can('Delete:CampusProject');
    }

    public function deleteAny(AuthUser $authUser): bool
    {
        return $authUser->can('DeleteAny:CampusProject');
    }

    public function restore(AuthUser $authUser, CampusProject $campusProject): bool
    {
        return $authUser->can('Restore:CampusProject');
    }

    public function forceDelete(AuthUser $authUser, CampusProject $campusProject): bool
    {
        return $authUser->can('ForceDelete:CampusProject');
    }

    public function forceDeleteAny(AuthUser $authUser): bool
    {
        return $authUser->can('ForceDeleteAny:CampusProject');
    }

    public function restoreAny(AuthUser $authUser): bool
    {
        return $authUser->can('RestoreAny:CampusProject');
    }

    public function replicate(AuthUser $authUser, CampusProject $campusProject): bool
    {
        return $authUser->can('Replicate:CampusProject');
    }

    public function reorder(AuthUser $authUser): bool
    {
        return $authUser->can('Reorder:CampusProject');
    }
}
