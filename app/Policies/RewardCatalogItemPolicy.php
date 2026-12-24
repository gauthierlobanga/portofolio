<?php

declare(strict_types=1);

namespace App\Policies;

use App\Models\RewardCatalogItem;
use Illuminate\Auth\Access\HandlesAuthorization;
use Illuminate\Foundation\Auth\User as AuthUser;

class RewardCatalogItemPolicy
{
    use HandlesAuthorization;

    public function viewAny(AuthUser $authUser): bool
    {
        return $authUser->can('ViewAny:RewardCatalogItem');
    }

    public function view(AuthUser $authUser, RewardCatalogItem $rewardCatalogItem): bool
    {
        return $authUser->can('View:RewardCatalogItem');
    }

    public function create(AuthUser $authUser): bool
    {
        return $authUser->can('Create:RewardCatalogItem');
    }

    public function update(AuthUser $authUser, RewardCatalogItem $rewardCatalogItem): bool
    {
        return $authUser->can('Update:RewardCatalogItem');
    }

    public function delete(AuthUser $authUser, RewardCatalogItem $rewardCatalogItem): bool
    {
        return $authUser->can('Delete:RewardCatalogItem');
    }

    public function deleteAny(AuthUser $authUser): bool
    {
        return $authUser->can('DeleteAny:RewardCatalogItem');
    }

    public function restore(AuthUser $authUser, RewardCatalogItem $rewardCatalogItem): bool
    {
        return $authUser->can('Restore:RewardCatalogItem');
    }

    public function forceDelete(AuthUser $authUser, RewardCatalogItem $rewardCatalogItem): bool
    {
        return $authUser->can('ForceDelete:RewardCatalogItem');
    }

    public function forceDeleteAny(AuthUser $authUser): bool
    {
        return $authUser->can('ForceDeleteAny:RewardCatalogItem');
    }

    public function restoreAny(AuthUser $authUser): bool
    {
        return $authUser->can('RestoreAny:RewardCatalogItem');
    }

    public function replicate(AuthUser $authUser, RewardCatalogItem $rewardCatalogItem): bool
    {
        return $authUser->can('Replicate:RewardCatalogItem');
    }

    public function reorder(AuthUser $authUser): bool
    {
        return $authUser->can('Reorder:RewardCatalogItem');
    }
}
