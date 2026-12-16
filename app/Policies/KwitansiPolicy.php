<?php

declare(strict_types=1);

namespace App\Policies;

use Illuminate\Foundation\Auth\User as AuthUser;
use App\Models\Kwitansi;
use Illuminate\Auth\Access\HandlesAuthorization;

class KwitansiPolicy
{
    use HandlesAuthorization;
    
    public function viewAny(AuthUser $authUser): bool
    {
        return $authUser->can('ViewAny:Kwitansi');
    }

    public function view(AuthUser $authUser, Kwitansi $kwitansi): bool
    {
        return $authUser->can('View:Kwitansi');
    }

    public function create(AuthUser $authUser): bool
    {
        return $authUser->can('Create:Kwitansi');
    }

    public function update(AuthUser $authUser, Kwitansi $kwitansi): bool
    {
        return $authUser->can('Update:Kwitansi');
    }

    public function delete(AuthUser $authUser, Kwitansi $kwitansi): bool
    {
        return $authUser->can('Delete:Kwitansi');
    }

    public function deleteAny(AuthUser $authUser): bool
    {
        return $authUser->can('DeleteAny:Kwitansi');
    }

    public function restore(AuthUser $authUser, Kwitansi $kwitansi): bool
    {
        return $authUser->can('Restore:Kwitansi');
    }

    public function forceDelete(AuthUser $authUser, Kwitansi $kwitansi): bool
    {
        return $authUser->can('ForceDelete:Kwitansi');
    }

    public function forceDeleteAny(AuthUser $authUser): bool
    {
        return $authUser->can('ForceDeleteAny:Kwitansi');
    }

    public function restoreAny(AuthUser $authUser): bool
    {
        return $authUser->can('RestoreAny:Kwitansi');
    }

    public function replicate(AuthUser $authUser, Kwitansi $kwitansi): bool
    {
        return $authUser->can('Replicate:Kwitansi');
    }

    public function reorder(AuthUser $authUser): bool
    {
        return $authUser->can('Reorder:Kwitansi');
    }

}