<?php

declare(strict_types=1);

namespace App\Policies;

use Illuminate\Foundation\Auth\User as AuthUser;
use App\Models\DaftarVendor;
use Illuminate\Auth\Access\HandlesAuthorization;

class DaftarVendorPolicy
{
    use HandlesAuthorization;
    
    public function viewAny(AuthUser $authUser): bool
    {
        return $authUser->can('ViewAny:DaftarVendor');
    }

    public function view(AuthUser $authUser, DaftarVendor $daftarVendor): bool
    {
        return $authUser->can('View:DaftarVendor');
    }

    public function create(AuthUser $authUser): bool
    {
        return $authUser->can('Create:DaftarVendor');
    }

    public function update(AuthUser $authUser, DaftarVendor $daftarVendor): bool
    {
        return $authUser->can('Update:DaftarVendor');
    }

    public function delete(AuthUser $authUser, DaftarVendor $daftarVendor): bool
    {
        return $authUser->can('Delete:DaftarVendor');
    }

    public function deleteAny(AuthUser $authUser): bool
    {
        return $authUser->can('DeleteAny:DaftarVendor');
    }

    public function restore(AuthUser $authUser, DaftarVendor $daftarVendor): bool
    {
        return $authUser->can('Restore:DaftarVendor');
    }

    public function forceDelete(AuthUser $authUser, DaftarVendor $daftarVendor): bool
    {
        return $authUser->can('ForceDelete:DaftarVendor');
    }

    public function forceDeleteAny(AuthUser $authUser): bool
    {
        return $authUser->can('ForceDeleteAny:DaftarVendor');
    }

    public function restoreAny(AuthUser $authUser): bool
    {
        return $authUser->can('RestoreAny:DaftarVendor');
    }

    public function replicate(AuthUser $authUser, DaftarVendor $daftarVendor): bool
    {
        return $authUser->can('Replicate:DaftarVendor');
    }

    public function reorder(AuthUser $authUser): bool
    {
        return $authUser->can('Reorder:DaftarVendor');
    }

}