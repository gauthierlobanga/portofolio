<?php

declare(strict_types=1);

namespace App\Policies;

use App\Models\PlatformAiRequest;
use Illuminate\Auth\Access\HandlesAuthorization;
use Illuminate\Foundation\Auth\User as AuthUser;

class PlatformAiRequestPolicy
{
    use HandlesAuthorization;

    public function viewAny(AuthUser $authUser): bool
    {
        return $authUser->can('ViewAny:PlatformAiRequest');
    }

    public function view(AuthUser $authUser, PlatformAiRequest $platformAiRequest): bool
    {
        return $authUser->can('View:PlatformAiRequest');
    }

    public function create(AuthUser $authUser): bool
    {
        return $authUser->can('Create:PlatformAiRequest');
    }

    public function update(AuthUser $authUser, PlatformAiRequest $platformAiRequest): bool
    {
        return $authUser->can('Update:PlatformAiRequest');
    }

    public function delete(AuthUser $authUser, PlatformAiRequest $platformAiRequest): bool
    {
        return $authUser->can('Delete:PlatformAiRequest');
    }

    public function deleteAny(AuthUser $authUser): bool
    {
        return $authUser->can('DeleteAny:PlatformAiRequest');
    }

    public function restore(AuthUser $authUser, PlatformAiRequest $platformAiRequest): bool
    {
        return $authUser->can('Restore:PlatformAiRequest');
    }

    public function forceDelete(AuthUser $authUser, PlatformAiRequest $platformAiRequest): bool
    {
        return $authUser->can('ForceDelete:PlatformAiRequest');
    }

    public function forceDeleteAny(AuthUser $authUser): bool
    {
        return $authUser->can('ForceDeleteAny:PlatformAiRequest');
    }

    public function restoreAny(AuthUser $authUser): bool
    {
        return $authUser->can('RestoreAny:PlatformAiRequest');
    }

    public function replicate(AuthUser $authUser, PlatformAiRequest $platformAiRequest): bool
    {
        return $authUser->can('Replicate:PlatformAiRequest');
    }

    public function reorder(AuthUser $authUser): bool
    {
        return $authUser->can('Reorder:PlatformAiRequest');
    }
}
