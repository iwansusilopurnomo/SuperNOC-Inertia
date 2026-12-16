<?php

declare(strict_types=1);

namespace App\Policies;

use Illuminate\Foundation\Auth\User as AuthUser;
use App\Models\MetroFollowUpReminder;
use Illuminate\Auth\Access\HandlesAuthorization;

class MetroFollowUpReminderPolicy
{
    use HandlesAuthorization;

    public function before(AuthUser $authUser, string $ability): ?bool
    {
        if (method_exists($authUser, 'hasRole') && $authUser->hasRole('super_admin')) {
            return true;
        }

        return null;
    }
    
    public function viewAny(AuthUser $authUser): bool
    {
        return $authUser->can('ViewAny:MetroFollowUpReminder');
    }

    public function view(AuthUser $authUser, MetroFollowUpReminder $metroFollowUpReminder): bool
    {
        return $authUser->can('View:MetroFollowUpReminder');
    }

    public function create(AuthUser $authUser): bool
    {
        return $authUser->can('Create:MetroFollowUpReminder');
    }

    public function update(AuthUser $authUser, MetroFollowUpReminder $metroFollowUpReminder): bool
    {
        return $authUser->can('Update:MetroFollowUpReminder');
    }

    public function delete(AuthUser $authUser, MetroFollowUpReminder $metroFollowUpReminder): bool
    {
        return $authUser->can('Delete:MetroFollowUpReminder');
    }

    public function deleteAny(AuthUser $authUser): bool
    {
        return $authUser->can('DeleteAny:MetroFollowUpReminder');
    }

    public function restore(AuthUser $authUser, MetroFollowUpReminder $metroFollowUpReminder): bool
    {
        return $authUser->can('Restore:MetroFollowUpReminder');
    }

    public function forceDelete(AuthUser $authUser, MetroFollowUpReminder $metroFollowUpReminder): bool
    {
        return $authUser->can('ForceDelete:MetroFollowUpReminder');
    }

    public function forceDeleteAny(AuthUser $authUser): bool
    {
        return $authUser->can('ForceDeleteAny:MetroFollowUpReminder');
    }

    public function restoreAny(AuthUser $authUser): bool
    {
        return $authUser->can('RestoreAny:MetroFollowUpReminder');
    }

    public function replicate(AuthUser $authUser, MetroFollowUpReminder $metroFollowUpReminder): bool
    {
        return $authUser->can('Replicate:MetroFollowUpReminder');
    }

    public function reorder(AuthUser $authUser): bool
    {
        return $authUser->can('Reorder:MetroFollowUpReminder');
    }

}