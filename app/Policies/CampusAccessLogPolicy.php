<?php

declare(strict_types=1);

namespace App\Policies;

use App\Models\CampusAccessLog;
use Illuminate\Auth\Access\HandlesAuthorization;
use Illuminate\Foundation\Auth\User as AuthUser;

class CampusAccessLogPolicy
{
    use HandlesAuthorization;

    public function viewAny(AuthUser $authUser): bool
    {
        return $authUser->can('ViewAny:CampusAccessLog');
    }

    public function view(AuthUser $authUser, CampusAccessLog $campusAccessLog): bool
    {
        return $authUser->can('View:CampusAccessLog');
    }

    public function create(AuthUser $authUser): bool
    {
        return $authUser->can('Create:CampusAccessLog');
    }

    public function update(AuthUser $authUser, CampusAccessLog $campusAccessLog): bool
    {
        return $authUser->can('Update:CampusAccessLog');
    }

    public function delete(AuthUser $authUser, CampusAccessLog $campusAccessLog): bool
    {
        return $authUser->can('Delete:CampusAccessLog');
    }

    public function deleteAny(AuthUser $authUser): bool
    {
        return $authUser->can('DeleteAny:CampusAccessLog');
    }

    public function restore(AuthUser $authUser, CampusAccessLog $campusAccessLog): bool
    {
        return $authUser->can('Restore:CampusAccessLog');
    }

    public function forceDelete(AuthUser $authUser, CampusAccessLog $campusAccessLog): bool
    {
        return $authUser->can('ForceDelete:CampusAccessLog');
    }

    public function forceDeleteAny(AuthUser $authUser): bool
    {
        return $authUser->can('ForceDeleteAny:CampusAccessLog');
    }

    public function restoreAny(AuthUser $authUser): bool
    {
        return $authUser->can('RestoreAny:CampusAccessLog');
    }

    public function replicate(AuthUser $authUser, CampusAccessLog $campusAccessLog): bool
    {
        return $authUser->can('Replicate:CampusAccessLog');
    }

    public function reorder(AuthUser $authUser): bool
    {
        return $authUser->can('Reorder:CampusAccessLog');
    }
}
