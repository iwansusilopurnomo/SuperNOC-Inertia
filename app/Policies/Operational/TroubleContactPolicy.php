<?php

declare(strict_types=1);

namespace App\Policies\Operational;

use Illuminate\Foundation\Auth\User as AuthUser;
use App\Models\Operational\TroubleContact;
use Illuminate\Auth\Access\HandlesAuthorization;

class TroubleContactPolicy
{
    use HandlesAuthorization;
    
    public function viewAny(AuthUser $authUser): bool
    {
        return $authUser->can('ViewAny:TroubleContact');
    }

    public function view(AuthUser $authUser, TroubleContact $troubleContact): bool
    {
        return $authUser->can('View:TroubleContact');
    }

    public function create(AuthUser $authUser): bool
    {
        return $authUser->can('Create:TroubleContact');
    }

    public function update(AuthUser $authUser, TroubleContact $troubleContact): bool
    {
        return $authUser->can('Update:TroubleContact');
    }

    public function delete(AuthUser $authUser, TroubleContact $troubleContact): bool
    {
        return $authUser->can('Delete:TroubleContact');
    }

    public function deleteAny(AuthUser $authUser): bool
    {
        return $authUser->can('DeleteAny:TroubleContact');
    }

    public function restore(AuthUser $authUser, TroubleContact $troubleContact): bool
    {
        return $authUser->can('Restore:TroubleContact');
    }

    public function forceDelete(AuthUser $authUser, TroubleContact $troubleContact): bool
    {
        return $authUser->can('ForceDelete:TroubleContact');
    }

    public function forceDeleteAny(AuthUser $authUser): bool
    {
        return $authUser->can('ForceDeleteAny:TroubleContact');
    }

    public function restoreAny(AuthUser $authUser): bool
    {
        return $authUser->can('RestoreAny:TroubleContact');
    }

    public function replicate(AuthUser $authUser, TroubleContact $troubleContact): bool
    {
        return $authUser->can('Replicate:TroubleContact');
    }

    public function reorder(AuthUser $authUser): bool
    {
        return $authUser->can('Reorder:TroubleContact');
    }

}