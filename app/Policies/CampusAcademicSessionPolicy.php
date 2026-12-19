<?php

declare(strict_types=1);

namespace App\Policies;

use App\Models\CampusAcademicSession;
use Illuminate\Auth\Access\HandlesAuthorization;
use Illuminate\Foundation\Auth\User as AuthUser;

class CampusAcademicSessionPolicy
{
    use HandlesAuthorization;

    public function viewAny(AuthUser $authUser): bool
    {
        return $authUser->can('ViewAny:CampusAcademicSession');
    }

    public function view(AuthUser $authUser, CampusAcademicSession $campusAcademicSession): bool
    {
        return $authUser->can('View:CampusAcademicSession');
    }

    public function create(AuthUser $authUser): bool
    {
        return $authUser->can('Create:CampusAcademicSession');
    }

    public function update(AuthUser $authUser, CampusAcademicSession $campusAcademicSession): bool
    {
        return $authUser->can('Update:CampusAcademicSession');
    }

    public function delete(AuthUser $authUser, CampusAcademicSession $campusAcademicSession): bool
    {
        return $authUser->can('Delete:CampusAcademicSession');
    }

    public function deleteAny(AuthUser $authUser): bool
    {
        return $authUser->can('DeleteAny:CampusAcademicSession');
    }

    public function restore(AuthUser $authUser, CampusAcademicSession $campusAcademicSession): bool
    {
        return $authUser->can('Restore:CampusAcademicSession');
    }

    public function forceDelete(AuthUser $authUser, CampusAcademicSession $campusAcademicSession): bool
    {
        return $authUser->can('ForceDelete:CampusAcademicSession');
    }

    public function forceDeleteAny(AuthUser $authUser): bool
    {
        return $authUser->can('ForceDeleteAny:CampusAcademicSession');
    }

    public function restoreAny(AuthUser $authUser): bool
    {
        return $authUser->can('RestoreAny:CampusAcademicSession');
    }

    public function replicate(AuthUser $authUser, CampusAcademicSession $campusAcademicSession): bool
    {
        return $authUser->can('Replicate:CampusAcademicSession');
    }

    public function reorder(AuthUser $authUser): bool
    {
        return $authUser->can('Reorder:CampusAcademicSession');
    }
}
