<?php

declare(strict_types=1);

namespace App\Policies;

use Illuminate\Foundation\Auth\User as AuthUser;
use App\Models\OrderBarang;
use Illuminate\Auth\Access\HandlesAuthorization;

class OrderBarangPolicy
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
        return $authUser->can('ViewAny:OrderBarang');
    }

    public function view(AuthUser $authUser, OrderBarang $orderBarang): bool
    {
        return $authUser->can('View:OrderBarang');
    }

    public function create(AuthUser $authUser): bool
    {
        return $authUser->can('Create:OrderBarang');
    }

    public function update(AuthUser $authUser, OrderBarang $orderBarang): bool
    {
        return $authUser->can('Update:OrderBarang');
    }

    public function delete(AuthUser $authUser, OrderBarang $orderBarang): bool
    {
        return $authUser->can('Delete:OrderBarang');
    }

    public function deleteAny(AuthUser $authUser): bool
    {
        return $authUser->can('DeleteAny:OrderBarang');
    }

    public function restore(AuthUser $authUser, OrderBarang $orderBarang): bool
    {
        return $authUser->can('Restore:OrderBarang');
    }

    public function forceDelete(AuthUser $authUser, OrderBarang $orderBarang): bool
    {
        return $authUser->can('ForceDelete:OrderBarang');
    }

    public function forceDeleteAny(AuthUser $authUser): bool
    {
        return $authUser->can('ForceDeleteAny:OrderBarang');
    }

    public function restoreAny(AuthUser $authUser): bool
    {
        return $authUser->can('RestoreAny:OrderBarang');
    }

    public function replicate(AuthUser $authUser, OrderBarang $orderBarang): bool
    {
        return $authUser->can('Replicate:OrderBarang');
    }

    public function reorder(AuthUser $authUser): bool
    {
        return $authUser->can('Reorder:OrderBarang');
    }

}