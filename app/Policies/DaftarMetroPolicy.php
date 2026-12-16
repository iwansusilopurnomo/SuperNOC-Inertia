<?php

declare(strict_types=1);

namespace App\Policies;

use Illuminate\Foundation\Auth\User as AuthUser;
use App\Models\DaftarMetro;
use Illuminate\Auth\Access\HandlesAuthorization;

class DaftarMetroPolicy
{
    use HandlesAuthorization;
    
    public function viewAny(AuthUser $authUser): bool
    {
        return $authUser->can('ViewAny:DaftarMetro');
    }

    public function view(AuthUser $authUser, DaftarMetro $daftarMetro): bool
    {
        return $authUser->can('View:DaftarMetro');
    }

    public function create(AuthUser $authUser): bool
    {
        return $authUser->can('Create:DaftarMetro');
    }

    public function update(AuthUser $authUser, DaftarMetro $daftarMetro): bool
    {
        return $authUser->can('Update:DaftarMetro');
    }

    public function delete(AuthUser $authUser, DaftarMetro $daftarMetro): bool
    {
        return $authUser->can('Delete:DaftarMetro');
    }

    public function deleteAny(AuthUser $authUser): bool
    {
        return $authUser->can('DeleteAny:DaftarMetro');
    }

    public function restore(AuthUser $authUser, DaftarMetro $daftarMetro): bool
    {
        return $authUser->can('Restore:DaftarMetro');
    }

    public function forceDelete(AuthUser $authUser, DaftarMetro $daftarMetro): bool
    {
        return $authUser->can('ForceDelete:DaftarMetro');
    }

    public function forceDeleteAny(AuthUser $authUser): bool
    {
        return $authUser->can('ForceDeleteAny:DaftarMetro');
    }

    public function restoreAny(AuthUser $authUser): bool
    {
        return $authUser->can('RestoreAny:DaftarMetro');
    }

    public function replicate(AuthUser $authUser, DaftarMetro $daftarMetro): bool
    {
        return $authUser->can('Replicate:DaftarMetro');
    }

    public function reorder(AuthUser $authUser): bool
    {
        return $authUser->can('Reorder:DaftarMetro');
    }

}