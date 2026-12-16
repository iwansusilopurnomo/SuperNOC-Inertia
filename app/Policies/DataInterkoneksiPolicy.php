<?php

declare(strict_types=1);

namespace App\Policies;

use Illuminate\Foundation\Auth\User as AuthUser;
use App\Models\DataInterkoneksi;
use Illuminate\Auth\Access\HandlesAuthorization;

class DataInterkoneksiPolicy
{
    use HandlesAuthorization;
    
    public function viewAny(AuthUser $authUser): bool
    {
        return $authUser->can('ViewAny:DataInterkoneksi');
    }

    public function view(AuthUser $authUser, DataInterkoneksi $dataInterkoneksi): bool
    {
        return $authUser->can('View:DataInterkoneksi');
    }

    public function create(AuthUser $authUser): bool
    {
        return $authUser->can('Create:DataInterkoneksi');
    }

    public function update(AuthUser $authUser, DataInterkoneksi $dataInterkoneksi): bool
    {
        return $authUser->can('Update:DataInterkoneksi');
    }

    public function delete(AuthUser $authUser, DataInterkoneksi $dataInterkoneksi): bool
    {
        return $authUser->can('Delete:DataInterkoneksi');
    }

    public function deleteAny(AuthUser $authUser): bool
    {
        return $authUser->can('DeleteAny:DataInterkoneksi');
    }

    public function restore(AuthUser $authUser, DataInterkoneksi $dataInterkoneksi): bool
    {
        return $authUser->can('Restore:DataInterkoneksi');
    }

    public function forceDelete(AuthUser $authUser, DataInterkoneksi $dataInterkoneksi): bool
    {
        return $authUser->can('ForceDelete:DataInterkoneksi');
    }

    public function forceDeleteAny(AuthUser $authUser): bool
    {
        return $authUser->can('ForceDeleteAny:DataInterkoneksi');
    }

    public function restoreAny(AuthUser $authUser): bool
    {
        return $authUser->can('RestoreAny:DataInterkoneksi');
    }

    public function replicate(AuthUser $authUser, DataInterkoneksi $dataInterkoneksi): bool
    {
        return $authUser->can('Replicate:DataInterkoneksi');
    }

    public function reorder(AuthUser $authUser): bool
    {
        return $authUser->can('Reorder:DataInterkoneksi');
    }

}