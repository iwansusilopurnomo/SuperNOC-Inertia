<?php

declare(strict_types=1);

namespace App\Policies;

use Illuminate\Foundation\Auth\User as AuthUser;
use App\Models\EndUserLog;
use Illuminate\Auth\Access\HandlesAuthorization;

class EndUserLogPolicy
{
    use HandlesAuthorization;
    
    public function viewAny(AuthUser $authUser): bool
    {
        return $authUser->can('ViewAny:EndUserLog');
    }

    public function view(AuthUser $authUser, EndUserLog $endUserLog): bool
    {
        return $authUser->can('View:EndUserLog');
    }

    public function create(AuthUser $authUser): bool
    {
        return $authUser->can('Create:EndUserLog');
    }

    public function update(AuthUser $authUser, EndUserLog $endUserLog): bool
    {
        return $authUser->can('Update:EndUserLog');
    }

    public function delete(AuthUser $authUser, EndUserLog $endUserLog): bool
    {
        return $authUser->can('Delete:EndUserLog');
    }

    public function deleteAny(AuthUser $authUser): bool
    {
        return $authUser->can('DeleteAny:EndUserLog');
    }

    public function restore(AuthUser $authUser, EndUserLog $endUserLog): bool
    {
        return $authUser->can('Restore:EndUserLog');
    }

    public function forceDelete(AuthUser $authUser, EndUserLog $endUserLog): bool
    {
        return $authUser->can('ForceDelete:EndUserLog');
    }

    public function forceDeleteAny(AuthUser $authUser): bool
    {
        return $authUser->can('ForceDeleteAny:EndUserLog');
    }

    public function restoreAny(AuthUser $authUser): bool
    {
        return $authUser->can('RestoreAny:EndUserLog');
    }

    public function replicate(AuthUser $authUser, EndUserLog $endUserLog): bool
    {
        return $authUser->can('Replicate:EndUserLog');
    }

    public function reorder(AuthUser $authUser): bool
    {
        return $authUser->can('Reorder:EndUserLog');
    }

}