<?php

declare(strict_types=1);

namespace App\Policies;

use App\Models\PlatformUserConsent;
use Illuminate\Auth\Access\HandlesAuthorization;
use Illuminate\Foundation\Auth\User as AuthUser;

class PlatformUserConsentPolicy
{
    use HandlesAuthorization;

    public function viewAny(AuthUser $authUser): bool
    {
        return $authUser->can('ViewAny:PlatformUserConsent');
    }

    public function view(AuthUser $authUser, PlatformUserConsent $platformUserConsent): bool
    {
        return $authUser->can('View:PlatformUserConsent');
    }

    public function create(AuthUser $authUser): bool
    {
        return $authUser->can('Create:PlatformUserConsent');
    }

    public function update(AuthUser $authUser, PlatformUserConsent $platformUserConsent): bool
    {
        return $authUser->can('Update:PlatformUserConsent');
    }

    public function delete(AuthUser $authUser, PlatformUserConsent $platformUserConsent): bool
    {
        return $authUser->can('Delete:PlatformUserConsent');
    }

    public function deleteAny(AuthUser $authUser): bool
    {
        return $authUser->can('DeleteAny:PlatformUserConsent');
    }

    public function restore(AuthUser $authUser, PlatformUserConsent $platformUserConsent): bool
    {
        return $authUser->can('Restore:PlatformUserConsent');
    }

    public function forceDelete(AuthUser $authUser, PlatformUserConsent $platformUserConsent): bool
    {
        return $authUser->can('ForceDelete:PlatformUserConsent');
    }

    public function forceDeleteAny(AuthUser $authUser): bool
    {
        return $authUser->can('ForceDeleteAny:PlatformUserConsent');
    }

    public function restoreAny(AuthUser $authUser): bool
    {
        return $authUser->can('RestoreAny:PlatformUserConsent');
    }

    public function replicate(AuthUser $authUser, PlatformUserConsent $platformUserConsent): bool
    {
        return $authUser->can('Replicate:PlatformUserConsent');
    }

    public function reorder(AuthUser $authUser): bool
    {
        return $authUser->can('Reorder:PlatformUserConsent');
    }
}
