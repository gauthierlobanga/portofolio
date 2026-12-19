<?php

declare(strict_types=1);

namespace App\Policies;

use App\Models\CampusAcademicAttendance;
use Illuminate\Auth\Access\HandlesAuthorization;
use Illuminate\Foundation\Auth\User as AuthUser;

class CampusAcademicAttendancePolicy
{
    use HandlesAuthorization;

    public function viewAny(AuthUser $authUser): bool
    {
        return $authUser->can('ViewAny:CampusAcademicAttendance');
    }

    public function view(AuthUser $authUser, CampusAcademicAttendance $campusAcademicAttendance): bool
    {
        return $authUser->can('View:CampusAcademicAttendance');
    }

    public function create(AuthUser $authUser): bool
    {
        return $authUser->can('Create:CampusAcademicAttendance');
    }

    public function update(AuthUser $authUser, CampusAcademicAttendance $campusAcademicAttendance): bool
    {
        return $authUser->can('Update:CampusAcademicAttendance');
    }

    public function delete(AuthUser $authUser, CampusAcademicAttendance $campusAcademicAttendance): bool
    {
        return $authUser->can('Delete:CampusAcademicAttendance');
    }

    public function deleteAny(AuthUser $authUser): bool
    {
        return $authUser->can('DeleteAny:CampusAcademicAttendance');
    }

    public function restore(AuthUser $authUser, CampusAcademicAttendance $campusAcademicAttendance): bool
    {
        return $authUser->can('Restore:CampusAcademicAttendance');
    }

    public function forceDelete(AuthUser $authUser, CampusAcademicAttendance $campusAcademicAttendance): bool
    {
        return $authUser->can('ForceDelete:CampusAcademicAttendance');
    }

    public function forceDeleteAny(AuthUser $authUser): bool
    {
        return $authUser->can('ForceDeleteAny:CampusAcademicAttendance');
    }

    public function restoreAny(AuthUser $authUser): bool
    {
        return $authUser->can('RestoreAny:CampusAcademicAttendance');
    }

    public function replicate(AuthUser $authUser, CampusAcademicAttendance $campusAcademicAttendance): bool
    {
        return $authUser->can('Replicate:CampusAcademicAttendance');
    }

    public function reorder(AuthUser $authUser): bool
    {
        return $authUser->can('Reorder:CampusAcademicAttendance');
    }
}
