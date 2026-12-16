<?php

declare(strict_types=1);

namespace App\Policies;

use Illuminate\Foundation\Auth\User as AuthUser;
use App\Models\DataInventory;
use Illuminate\Auth\Access\HandlesAuthorization;

class DataInventoryPolicy
{
    use HandlesAuthorization;
    
    public function viewAny(AuthUser $authUser): bool
    {
        return $authUser->can('ViewAny:DataInventory');
    }

    public function view(AuthUser $authUser, DataInventory $dataInventory): bool
    {
        return $authUser->can('View:DataInventory');
    }

    public function create(AuthUser $authUser): bool
    {
        return $authUser->can('Create:DataInventory');
    }

    public function update(AuthUser $authUser, DataInventory $dataInventory): bool
    {
        return $authUser->can('Update:DataInventory');
    }

    public function delete(AuthUser $authUser, DataInventory $dataInventory): bool
    {
        return $authUser->can('Delete:DataInventory');
    }

    public function deleteAny(AuthUser $authUser): bool
    {
        return $authUser->can('DeleteAny:DataInventory');
    }

    public function restore(AuthUser $authUser, DataInventory $dataInventory): bool
    {
        return $authUser->can('Restore:DataInventory');
    }

    public function forceDelete(AuthUser $authUser, DataInventory $dataInventory): bool
    {
        return $authUser->can('ForceDelete:DataInventory');
    }

    public function forceDeleteAny(AuthUser $authUser): bool
    {
        return $authUser->can('ForceDeleteAny:DataInventory');
    }

    public function restoreAny(AuthUser $authUser): bool
    {
        return $authUser->can('RestoreAny:DataInventory');
    }

    public function replicate(AuthUser $authUser, DataInventory $dataInventory): bool
    {
        return $authUser->can('Replicate:DataInventory');
    }

    public function reorder(AuthUser $authUser): bool
    {
        return $authUser->can('Reorder:DataInventory');
    }

}