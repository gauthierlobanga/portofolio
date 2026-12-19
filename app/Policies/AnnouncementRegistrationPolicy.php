<?php

declare(strict_types=1);

namespace App\Policies;

use App\Models\AnnouncementRegistration;
use Illuminate\Auth\Access\HandlesAuthorization;
use Illuminate\Foundation\Auth\User as AuthUser;

class AnnouncementRegistrationPolicy
{
    use HandlesAuthorization;

    public function viewAny(AuthUser $authUser): bool
    {
        return $authUser->can('ViewAny:AnnouncementRegistration');
    }

    public function view(AuthUser $authUser, AnnouncementRegistration $announcementRegistration): bool
    {
        return $authUser->can('View:AnnouncementRegistration');
    }

    public function create(AuthUser $authUser): bool
    {
        return $authUser->can('Create:AnnouncementRegistration');
    }

    public function update(AuthUser $authUser, AnnouncementRegistration $announcementRegistration): bool
    {
        return $authUser->can('Update:AnnouncementRegistration');
    }

    public function delete(AuthUser $authUser, AnnouncementRegistration $announcementRegistration): bool
    {
        return $authUser->can('Delete:AnnouncementRegistration');
    }

    public function deleteAny(AuthUser $authUser): bool
    {
        return $authUser->can('DeleteAny:AnnouncementRegistration');
    }

    public function restore(AuthUser $authUser, AnnouncementRegistration $announcementRegistration): bool
    {
        return $authUser->can('Restore:AnnouncementRegistration');
    }

    public function forceDelete(AuthUser $authUser, AnnouncementRegistration $announcementRegistration): bool
    {
        return $authUser->can('ForceDelete:AnnouncementRegistration');
    }

    public function forceDeleteAny(AuthUser $authUser): bool
    {
        return $authUser->can('ForceDeleteAny:AnnouncementRegistration');
    }

    public function restoreAny(AuthUser $authUser): bool
    {
        return $authUser->can('RestoreAny:AnnouncementRegistration');
    }

    public function replicate(AuthUser $authUser, AnnouncementRegistration $announcementRegistration): bool
    {
        return $authUser->can('Replicate:AnnouncementRegistration');
    }

    public function reorder(AuthUser $authUser): bool
    {
        return $authUser->can('Reorder:AnnouncementRegistration');
    }
}
