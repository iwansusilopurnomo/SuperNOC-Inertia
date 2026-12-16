<?php

declare(strict_types=1);

namespace App\Policies;

use Illuminate\Foundation\Auth\User as AuthUser;
use App\Models\GoodsOut;
use Illuminate\Auth\Access\HandlesAuthorization;

class GoodsOutPolicy
{
    use HandlesAuthorization;
    
    public function viewAny(AuthUser $authUser): bool
    {
        return $authUser->can('ViewAny:GoodsOut');
    }

    public function view(AuthUser $authUser, GoodsOut $goodsOut): bool
    {
        return $authUser->can('View:GoodsOut');
    }

    public function create(AuthUser $authUser): bool
    {
        return $authUser->can('Create:GoodsOut');
    }

    public function update(AuthUser $authUser, GoodsOut $goodsOut): bool
    {
        return $authUser->can('Update:GoodsOut');
    }

    public function delete(AuthUser $authUser, GoodsOut $goodsOut): bool
    {
        return $authUser->can('Delete:GoodsOut');
    }

    public function deleteAny(AuthUser $authUser): bool
    {
        return $authUser->can('DeleteAny:GoodsOut');
    }

    public function restore(AuthUser $authUser, GoodsOut $goodsOut): bool
    {
        return $authUser->can('Restore:GoodsOut');
    }

    public function forceDelete(AuthUser $authUser, GoodsOut $goodsOut): bool
    {
        return $authUser->can('ForceDelete:GoodsOut');
    }

    public function forceDeleteAny(AuthUser $authUser): bool
    {
        return $authUser->can('ForceDeleteAny:GoodsOut');
    }

    public function restoreAny(AuthUser $authUser): bool
    {
        return $authUser->can('RestoreAny:GoodsOut');
    }

    public function replicate(AuthUser $authUser, GoodsOut $goodsOut): bool
    {
        return $authUser->can('Replicate:GoodsOut');
    }

    public function reorder(AuthUser $authUser): bool
    {
        return $authUser->can('Reorder:GoodsOut');
    }

}