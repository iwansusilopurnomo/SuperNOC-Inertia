<?php

declare(strict_types=1);

namespace App\Policies;

use Illuminate\Foundation\Auth\User as AuthUser;
use App\Models\DataBarangKeluar;
use Illuminate\Auth\Access\HandlesAuthorization;

class DataBarangKeluarPolicy
{
    use HandlesAuthorization;
    
    public function viewAny(AuthUser $authUser): bool
    {
        return $authUser->can('ViewAny:DataBarangKeluar');
    }

    public function view(AuthUser $authUser, DataBarangKeluar $dataBarangKeluar): bool
    {
        return $authUser->can('View:DataBarangKeluar');
    }

    public function create(AuthUser $authUser): bool
    {
        return $authUser->can('Create:DataBarangKeluar');
    }

    public function update(AuthUser $authUser, DataBarangKeluar $dataBarangKeluar): bool
    {
        return $authUser->can('Update:DataBarangKeluar');
    }

    public function delete(AuthUser $authUser, DataBarangKeluar $dataBarangKeluar): bool
    {
        return $authUser->can('Delete:DataBarangKeluar');
    }

    public function deleteAny(AuthUser $authUser): bool
    {
        return $authUser->can('DeleteAny:DataBarangKeluar');
    }

    public function restore(AuthUser $authUser, DataBarangKeluar $dataBarangKeluar): bool
    {
        return $authUser->can('Restore:DataBarangKeluar');
    }

    public function forceDelete(AuthUser $authUser, DataBarangKeluar $dataBarangKeluar): bool
    {
        return $authUser->can('ForceDelete:DataBarangKeluar');
    }

    public function forceDeleteAny(AuthUser $authUser): bool
    {
        return $authUser->can('ForceDeleteAny:DataBarangKeluar');
    }

    public function restoreAny(AuthUser $authUser): bool
    {
        return $authUser->can('RestoreAny:DataBarangKeluar');
    }

    public function replicate(AuthUser $authUser, DataBarangKeluar $dataBarangKeluar): bool
    {
        return $authUser->can('Replicate:DataBarangKeluar');
    }

    public function reorder(AuthUser $authUser): bool
    {
        return $authUser->can('Reorder:DataBarangKeluar');
    }

}