<?php

declare(strict_types=1);

namespace App\Policies;

use App\Models\CampusJournalEntry;
use Illuminate\Auth\Access\HandlesAuthorization;
use Illuminate\Foundation\Auth\User as AuthUser;

class CampusJournalEntryPolicy
{
    use HandlesAuthorization;

    public function viewAny(AuthUser $authUser): bool
    {
        return $authUser->can('ViewAny:CampusJournalEntry');
    }

    public function view(AuthUser $authUser, CampusJournalEntry $campusJournalEntry): bool
    {
        return $authUser->can('View:CampusJournalEntry');
    }

    public function create(AuthUser $authUser): bool
    {
        return $authUser->can('Create:CampusJournalEntry');
    }

    public function update(AuthUser $authUser, CampusJournalEntry $campusJournalEntry): bool
    {
        return $authUser->can('Update:CampusJournalEntry');
    }

    public function delete(AuthUser $authUser, CampusJournalEntry $campusJournalEntry): bool
    {
        return $authUser->can('Delete:CampusJournalEntry');
    }

    public function deleteAny(AuthUser $authUser): bool
    {
        return $authUser->can('DeleteAny:CampusJournalEntry');
    }

    public function restore(AuthUser $authUser, CampusJournalEntry $campusJournalEntry): bool
    {
        return $authUser->can('Restore:CampusJournalEntry');
    }

    public function forceDelete(AuthUser $authUser, CampusJournalEntry $campusJournalEntry): bool
    {
        return $authUser->can('ForceDelete:CampusJournalEntry');
    }

    public function forceDeleteAny(AuthUser $authUser): bool
    {
        return $authUser->can('ForceDeleteAny:CampusJournalEntry');
    }

    public function restoreAny(AuthUser $authUser): bool
    {
        return $authUser->can('RestoreAny:CampusJournalEntry');
    }

    public function replicate(AuthUser $authUser, CampusJournalEntry $campusJournalEntry): bool
    {
        return $authUser->can('Replicate:CampusJournalEntry');
    }

    public function reorder(AuthUser $authUser): bool
    {
        return $authUser->can('Reorder:CampusJournalEntry');
    }
}
