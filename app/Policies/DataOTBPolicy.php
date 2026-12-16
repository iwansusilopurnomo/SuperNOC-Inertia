<?php

declare(strict_types=1);

namespace App\Policies;

use Illuminate\Foundation\Auth\User as AuthUser;
use App\Models\DataOTB;
use Illuminate\Auth\Access\HandlesAuthorization;

class DataOTBPolicy
{
    use HandlesAuthorization;
    
    public function viewAny(AuthUser $authUser): bool
    {
        return $authUser->can('ViewAny:DataOTB');
    }

    public function view(AuthUser $authUser, DataOTB $dataOTB): bool
    {
        return $authUser->can('View:DataOTB');
    }

    public function create(AuthUser $authUser): bool
    {
        return $authUser->can('Create:DataOTB');
    }

    public function update(AuthUser $authUser, DataOTB $dataOTB): bool
    {
        return $authUser->can('Update:DataOTB');
    }

    public function delete(AuthUser $authUser, DataOTB $dataOTB): bool
    {
        return $authUser->can('Delete:DataOTB');
    }

    public function deleteAny(AuthUser $authUser): bool
    {
        return $authUser->can('DeleteAny:DataOTB');
    }

    public function restore(AuthUser $authUser, DataOTB $dataOTB): bool
    {
        return $authUser->can('Restore:DataOTB');
    }

    public function forceDelete(AuthUser $authUser, DataOTB $dataOTB): bool
    {
        return $authUser->can('ForceDelete:DataOTB');
    }

    public function forceDeleteAny(AuthUser $authUser): bool
    {
        return $authUser->can('ForceDeleteAny:DataOTB');
    }

    public function restoreAny(AuthUser $authUser): bool
    {
        return $authUser->can('RestoreAny:DataOTB');
    }

    public function replicate(AuthUser $authUser, DataOTB $dataOTB): bool
    {
        return $authUser->can('Replicate:DataOTB');
    }

    public function reorder(AuthUser $authUser): bool
    {
        return $authUser->can('Reorder:DataOTB');
    }

}