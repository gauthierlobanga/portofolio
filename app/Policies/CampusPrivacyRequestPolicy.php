<?php

declare(strict_types=1);

namespace App\Policies;

use App\Models\CampusPrivacyRequest;
use Illuminate\Auth\Access\HandlesAuthorization;
use Illuminate\Foundation\Auth\User as AuthUser;

class CampusPrivacyRequestPolicy
{
    use HandlesAuthorization;

    public function viewAny(AuthUser $authUser): bool
    {
        return $authUser->can('ViewAny:CampusPrivacyRequest');
    }

    public function view(AuthUser $authUser, CampusPrivacyRequest $campusPrivacyRequest): bool
    {
        return $authUser->can('View:CampusPrivacyRequest');
    }

    public function create(AuthUser $authUser): bool
    {
        return $authUser->can('Create:CampusPrivacyRequest');
    }

    public function update(AuthUser $authUser, CampusPrivacyRequest $campusPrivacyRequest): bool
    {
        return $authUser->can('Update:CampusPrivacyRequest');
    }

    public function delete(AuthUser $authUser, CampusPrivacyRequest $campusPrivacyRequest): bool
    {
        return $authUser->can('Delete:CampusPrivacyRequest');
    }

    public function deleteAny(AuthUser $authUser): bool
    {
        return $authUser->can('DeleteAny:CampusPrivacyRequest');
    }

    public function restore(AuthUser $authUser, CampusPrivacyRequest $campusPrivacyRequest): bool
    {
        return $authUser->can('Restore:CampusPrivacyRequest');
    }

    public function forceDelete(AuthUser $authUser, CampusPrivacyRequest $campusPrivacyRequest): bool
    {
        return $authUser->can('ForceDelete:CampusPrivacyRequest');
    }

    public function forceDeleteAny(AuthUser $authUser): bool
    {
        return $authUser->can('ForceDeleteAny:CampusPrivacyRequest');
    }

    public function restoreAny(AuthUser $authUser): bool
    {
        return $authUser->can('RestoreAny:CampusPrivacyRequest');
    }

    public function replicate(AuthUser $authUser, CampusPrivacyRequest $campusPrivacyRequest): bool
    {
        return $authUser->can('Replicate:CampusPrivacyRequest');
    }

    public function reorder(AuthUser $authUser): bool
    {
        return $authUser->can('Reorder:CampusPrivacyRequest');
    }
}
