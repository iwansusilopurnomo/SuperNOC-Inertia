<?php

declare(strict_types=1);

namespace App\Policies;

use Illuminate\Foundation\Auth\User as AuthUser;
use App\Models\PemutusanLayananPelanggan;
use Illuminate\Auth\Access\HandlesAuthorization;

class PemutusanLayananPelangganPolicy
{
    use HandlesAuthorization;
    
    public function viewAny(AuthUser $authUser): bool
    {
        return $authUser->can('ViewAny:PemutusanLayananPelanggan');
    }

    public function view(AuthUser $authUser, PemutusanLayananPelanggan $pemutusanLayananPelanggan): bool
    {
        return $authUser->can('View:PemutusanLayananPelanggan');
    }

    public function create(AuthUser $authUser): bool
    {
        return $authUser->can('Create:PemutusanLayananPelanggan');
    }

    public function update(AuthUser $authUser, PemutusanLayananPelanggan $pemutusanLayananPelanggan): bool
    {
        return $authUser->can('Update:PemutusanLayananPelanggan');
    }

    public function delete(AuthUser $authUser, PemutusanLayananPelanggan $pemutusanLayananPelanggan): bool
    {
        return $authUser->can('Delete:PemutusanLayananPelanggan');
    }

    public function deleteAny(AuthUser $authUser): bool
    {
        return $authUser->can('DeleteAny:PemutusanLayananPelanggan');
    }

    public function restore(AuthUser $authUser, PemutusanLayananPelanggan $pemutusanLayananPelanggan): bool
    {
        return $authUser->can('Restore:PemutusanLayananPelanggan');
    }

    public function forceDelete(AuthUser $authUser, PemutusanLayananPelanggan $pemutusanLayananPelanggan): bool
    {
        return $authUser->can('ForceDelete:PemutusanLayananPelanggan');
    }

    public function forceDeleteAny(AuthUser $authUser): bool
    {
        return $authUser->can('ForceDeleteAny:PemutusanLayananPelanggan');
    }

    public function restoreAny(AuthUser $authUser): bool
    {
        return $authUser->can('RestoreAny:PemutusanLayananPelanggan');
    }

    public function replicate(AuthUser $authUser, PemutusanLayananPelanggan $pemutusanLayananPelanggan): bool
    {
        return $authUser->can('Replicate:PemutusanLayananPelanggan');
    }

    public function reorder(AuthUser $authUser): bool
    {
        return $authUser->can('Reorder:PemutusanLayananPelanggan');
    }

}