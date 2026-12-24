<?php

declare(strict_types=1);

namespace App\Policies;

use App\Models\LocalizedContentTranslation;
use Illuminate\Auth\Access\HandlesAuthorization;
use Illuminate\Foundation\Auth\User as AuthUser;

class LocalizedContentTranslationPolicy
{
    use HandlesAuthorization;

    public function viewAny(AuthUser $authUser): bool
    {
        return $authUser->can('ViewAny:LocalizedContentTranslation');
    }

    public function view(AuthUser $authUser, LocalizedContentTranslation $localizedContentTranslation): bool
    {
        return $authUser->can('View:LocalizedContentTranslation');
    }

    public function create(AuthUser $authUser): bool
    {
        return $authUser->can('Create:LocalizedContentTranslation');
    }

    public function update(AuthUser $authUser, LocalizedContentTranslation $localizedContentTranslation): bool
    {
        return $authUser->can('Update:LocalizedContentTranslation');
    }

    public function delete(AuthUser $authUser, LocalizedContentTranslation $localizedContentTranslation): bool
    {
        return $authUser->can('Delete:LocalizedContentTranslation');
    }

    public function deleteAny(AuthUser $authUser): bool
    {
        return $authUser->can('DeleteAny:LocalizedContentTranslation');
    }

    public function restore(AuthUser $authUser, LocalizedContentTranslation $localizedContentTranslation): bool
    {
        return $authUser->can('Restore:LocalizedContentTranslation');
    }

    public function forceDelete(AuthUser $authUser, LocalizedContentTranslation $localizedContentTranslation): bool
    {
        return $authUser->can('ForceDelete:LocalizedContentTranslation');
    }

    public function forceDeleteAny(AuthUser $authUser): bool
    {
        return $authUser->can('ForceDeleteAny:LocalizedContentTranslation');
    }

    public function restoreAny(AuthUser $authUser): bool
    {
        return $authUser->can('RestoreAny:LocalizedContentTranslation');
    }

    public function replicate(AuthUser $authUser, LocalizedContentTranslation $localizedContentTranslation): bool
    {
        return $authUser->can('Replicate:LocalizedContentTranslation');
    }

    public function reorder(AuthUser $authUser): bool
    {
        return $authUser->can('Reorder:LocalizedContentTranslation');
    }
}
