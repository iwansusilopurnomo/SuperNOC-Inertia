<?php

declare(strict_types=1);

namespace App\Policies;

use Illuminate\Foundation\Auth\User as AuthUser;
use App\Models\PerubahanDataPelanggan;
use Illuminate\Auth\Access\HandlesAuthorization;

class PerubahanDataPelangganPolicy
{
    use HandlesAuthorization;
    
    public function viewAny(AuthUser $authUser): bool
    {
        return $authUser->can('ViewAny:PerubahanDataPelanggan');
    }

    public function view(AuthUser $authUser, PerubahanDataPelanggan $perubahanDataPelanggan): bool
    {
        return $authUser->can('View:PerubahanDataPelanggan');
    }

    public function create(AuthUser $authUser): bool
    {
        return $authUser->can('Create:PerubahanDataPelanggan');
    }

    public function update(AuthUser $authUser, PerubahanDataPelanggan $perubahanDataPelanggan): bool
    {
        return $authUser->can('Update:PerubahanDataPelanggan');
    }

    public function delete(AuthUser $authUser, PerubahanDataPelanggan $perubahanDataPelanggan): bool
    {
        return $authUser->can('Delete:PerubahanDataPelanggan');
    }

    public function deleteAny(AuthUser $authUser): bool
    {
        return $authUser->can('DeleteAny:PerubahanDataPelanggan');
    }

    public function restore(AuthUser $authUser, PerubahanDataPelanggan $perubahanDataPelanggan): bool
    {
        return $authUser->can('Restore:PerubahanDataPelanggan');
    }

    public function forceDelete(AuthUser $authUser, PerubahanDataPelanggan $perubahanDataPelanggan): bool
    {
        return $authUser->can('ForceDelete:PerubahanDataPelanggan');
    }

    public function forceDeleteAny(AuthUser $authUser): bool
    {
        return $authUser->can('ForceDeleteAny:PerubahanDataPelanggan');
    }

    public function restoreAny(AuthUser $authUser): bool
    {
        return $authUser->can('RestoreAny:PerubahanDataPelanggan');
    }

    public function replicate(AuthUser $authUser, PerubahanDataPelanggan $perubahanDataPelanggan): bool
    {
        return $authUser->can('Replicate:PerubahanDataPelanggan');
    }

    public function reorder(AuthUser $authUser): bool
    {
        return $authUser->can('Reorder:PerubahanDataPelanggan');
    }

}