<?php

declare(strict_types=1);

namespace App\Policies;

use Illuminate\Foundation\Auth\User as AuthUser;
use App\Models\GoodsIn;
use Illuminate\Auth\Access\HandlesAuthorization;

class GoodsInPolicy
{
    use HandlesAuthorization;
    
    public function viewAny(AuthUser $authUser): bool
    {
        return $authUser->can('ViewAny:GoodsIn');
    }

    public function view(AuthUser $authUser, GoodsIn $goodsIn): bool
    {
        return $authUser->can('View:GoodsIn');
    }

    public function create(AuthUser $authUser): bool
    {
        return $authUser->can('Create:GoodsIn');
    }

    public function update(AuthUser $authUser, GoodsIn $goodsIn): bool
    {
        return $authUser->can('Update:GoodsIn');
    }

    public function delete(AuthUser $authUser, GoodsIn $goodsIn): bool
    {
        return $authUser->can('Delete:GoodsIn');
    }

    public function deleteAny(AuthUser $authUser): bool
    {
        return $authUser->can('DeleteAny:GoodsIn');
    }

    public function restore(AuthUser $authUser, GoodsIn $goodsIn): bool
    {
        return $authUser->can('Restore:GoodsIn');
    }

    public function forceDelete(AuthUser $authUser, GoodsIn $goodsIn): bool
    {
        return $authUser->can('ForceDelete:GoodsIn');
    }

    public function forceDeleteAny(AuthUser $authUser): bool
    {
        return $authUser->can('ForceDeleteAny:GoodsIn');
    }

    public function restoreAny(AuthUser $authUser): bool
    {
        return $authUser->can('RestoreAny:GoodsIn');
    }

    public function replicate(AuthUser $authUser, GoodsIn $goodsIn): bool
    {
        return $authUser->can('Replicate:GoodsIn');
    }

    public function reorder(AuthUser $authUser): bool
    {
        return $authUser->can('Reorder:GoodsIn');
    }

}