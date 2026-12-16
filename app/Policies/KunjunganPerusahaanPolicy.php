<?php

declare(strict_types=1);

namespace App\Policies;

use Illuminate\Foundation\Auth\User as AuthUser;
use App\Models\KunjunganPerusahaan;
use Illuminate\Auth\Access\HandlesAuthorization;

class KunjunganPerusahaanPolicy
{
    use HandlesAuthorization;
    
    public function viewAny(AuthUser $authUser): bool
    {
        return $authUser->can('ViewAny:KunjunganPerusahaan');
    }

    public function view(AuthUser $authUser, KunjunganPerusahaan $kunjunganPerusahaan): bool
    {
        return $authUser->can('View:KunjunganPerusahaan');
    }

    public function create(AuthUser $authUser): bool
    {
        return $authUser->can('Create:KunjunganPerusahaan');
    }

    public function update(AuthUser $authUser, KunjunganPerusahaan $kunjunganPerusahaan): bool
    {
        return $authUser->can('Update:KunjunganPerusahaan');
    }

    public function delete(AuthUser $authUser, KunjunganPerusahaan $kunjunganPerusahaan): bool
    {
        return $authUser->can('Delete:KunjunganPerusahaan');
    }

    public function deleteAny(AuthUser $authUser): bool
    {
        return $authUser->can('DeleteAny:KunjunganPerusahaan');
    }

    public function restore(AuthUser $authUser, KunjunganPerusahaan $kunjunganPerusahaan): bool
    {
        return $authUser->can('Restore:KunjunganPerusahaan');
    }

    public function forceDelete(AuthUser $authUser, KunjunganPerusahaan $kunjunganPerusahaan): bool
    {
        return $authUser->can('ForceDelete:KunjunganPerusahaan');
    }

    public function forceDeleteAny(AuthUser $authUser): bool
    {
        return $authUser->can('ForceDeleteAny:KunjunganPerusahaan');
    }

    public function restoreAny(AuthUser $authUser): bool
    {
        return $authUser->can('RestoreAny:KunjunganPerusahaan');
    }

    public function replicate(AuthUser $authUser, KunjunganPerusahaan $kunjunganPerusahaan): bool
    {
        return $authUser->can('Replicate:KunjunganPerusahaan');
    }

    public function reorder(AuthUser $authUser): bool
    {
        return $authUser->can('Reorder:KunjunganPerusahaan');
    }

}