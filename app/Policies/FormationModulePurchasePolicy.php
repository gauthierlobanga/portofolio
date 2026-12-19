<?php

declare(strict_types=1);

namespace App\Policies;

use App\Models\FormationModulePurchase;
use Illuminate\Auth\Access\HandlesAuthorization;
use Illuminate\Foundation\Auth\User as AuthUser;

class FormationModulePurchasePolicy
{
    use HandlesAuthorization;

    public function viewAny(AuthUser $authUser): bool
    {
        return $authUser->can('ViewAny:FormationModulePurchase');
    }

    public function view(AuthUser $authUser, FormationModulePurchase $formationModulePurchase): bool
    {
        return $authUser->can('View:FormationModulePurchase');
    }

    public function create(AuthUser $authUser): bool
    {
        return $authUser->can('Create:FormationModulePurchase');
    }

    public function update(AuthUser $authUser, FormationModulePurchase $formationModulePurchase): bool
    {
        return $authUser->can('Update:FormationModulePurchase');
    }

    public function delete(AuthUser $authUser, FormationModulePurchase $formationModulePurchase): bool
    {
        return $authUser->can('Delete:FormationModulePurchase');
    }

    public function deleteAny(AuthUser $authUser): bool
    {
        return $authUser->can('DeleteAny:FormationModulePurchase');
    }

    public function restore(AuthUser $authUser, FormationModulePurchase $formationModulePurchase): bool
    {
        return $authUser->can('Restore:FormationModulePurchase');
    }

    public function forceDelete(AuthUser $authUser, FormationModulePurchase $formationModulePurchase): bool
    {
        return $authUser->can('ForceDelete:FormationModulePurchase');
    }

    public function forceDeleteAny(AuthUser $authUser): bool
    {
        return $authUser->can('ForceDeleteAny:FormationModulePurchase');
    }

    public function restoreAny(AuthUser $authUser): bool
    {
        return $authUser->can('RestoreAny:FormationModulePurchase');
    }

    public function replicate(AuthUser $authUser, FormationModulePurchase $formationModulePurchase): bool
    {
        return $authUser->can('Replicate:FormationModulePurchase');
    }

    public function reorder(AuthUser $authUser): bool
    {
        return $authUser->can('Reorder:FormationModulePurchase');
    }
}
