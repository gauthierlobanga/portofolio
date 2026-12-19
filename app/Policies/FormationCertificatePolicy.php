<?php

declare(strict_types=1);

namespace App\Policies;

use App\Models\FormationCertificate;
use Illuminate\Auth\Access\HandlesAuthorization;
use Illuminate\Foundation\Auth\User as AuthUser;

class FormationCertificatePolicy
{
    use HandlesAuthorization;

    public function viewAny(AuthUser $authUser): bool
    {
        return $authUser->can('ViewAny:FormationCertificate');
    }

    public function view(AuthUser $authUser, FormationCertificate $formationCertificate): bool
    {
        return $authUser->can('View:FormationCertificate');
    }

    public function create(AuthUser $authUser): bool
    {
        return $authUser->can('Create:FormationCertificate');
    }

    public function update(AuthUser $authUser, FormationCertificate $formationCertificate): bool
    {
        return $authUser->can('Update:FormationCertificate');
    }

    public function delete(AuthUser $authUser, FormationCertificate $formationCertificate): bool
    {
        return $authUser->can('Delete:FormationCertificate');
    }

    public function deleteAny(AuthUser $authUser): bool
    {
        return $authUser->can('DeleteAny:FormationCertificate');
    }

    public function restore(AuthUser $authUser, FormationCertificate $formationCertificate): bool
    {
        return $authUser->can('Restore:FormationCertificate');
    }

    public function forceDelete(AuthUser $authUser, FormationCertificate $formationCertificate): bool
    {
        return $authUser->can('ForceDelete:FormationCertificate');
    }

    public function forceDeleteAny(AuthUser $authUser): bool
    {
        return $authUser->can('ForceDeleteAny:FormationCertificate');
    }

    public function restoreAny(AuthUser $authUser): bool
    {
        return $authUser->can('RestoreAny:FormationCertificate');
    }

    public function replicate(AuthUser $authUser, FormationCertificate $formationCertificate): bool
    {
        return $authUser->can('Replicate:FormationCertificate');
    }

    public function reorder(AuthUser $authUser): bool
    {
        return $authUser->can('Reorder:FormationCertificate');
    }
}
