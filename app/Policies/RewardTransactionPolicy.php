<?php

declare(strict_types=1);

namespace App\Policies;

use App\Models\RewardTransaction;
use Illuminate\Auth\Access\HandlesAuthorization;
use Illuminate\Foundation\Auth\User as AuthUser;

class RewardTransactionPolicy
{
    use HandlesAuthorization;

    public function viewAny(AuthUser $authUser): bool
    {
        return $authUser->can('ViewAny:RewardTransaction');
    }

    public function view(AuthUser $authUser, RewardTransaction $rewardTransaction): bool
    {
        return $authUser->can('View:RewardTransaction');
    }

    public function create(AuthUser $authUser): bool
    {
        return $authUser->can('Create:RewardTransaction');
    }

    public function update(AuthUser $authUser, RewardTransaction $rewardTransaction): bool
    {
        return $authUser->can('Update:RewardTransaction');
    }

    public function delete(AuthUser $authUser, RewardTransaction $rewardTransaction): bool
    {
        return $authUser->can('Delete:RewardTransaction');
    }

    public function deleteAny(AuthUser $authUser): bool
    {
        return $authUser->can('DeleteAny:RewardTransaction');
    }

    public function restore(AuthUser $authUser, RewardTransaction $rewardTransaction): bool
    {
        return $authUser->can('Restore:RewardTransaction');
    }

    public function forceDelete(AuthUser $authUser, RewardTransaction $rewardTransaction): bool
    {
        return $authUser->can('ForceDelete:RewardTransaction');
    }

    public function forceDeleteAny(AuthUser $authUser): bool
    {
        return $authUser->can('ForceDeleteAny:RewardTransaction');
    }

    public function restoreAny(AuthUser $authUser): bool
    {
        return $authUser->can('RestoreAny:RewardTransaction');
    }

    public function replicate(AuthUser $authUser, RewardTransaction $rewardTransaction): bool
    {
        return $authUser->can('Replicate:RewardTransaction');
    }

    public function reorder(AuthUser $authUser): bool
    {
        return $authUser->can('Reorder:RewardTransaction');
    }
}
