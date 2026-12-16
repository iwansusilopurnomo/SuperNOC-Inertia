<?php

declare(strict_types=1);

namespace App\Policies;

use Illuminate\Foundation\Auth\User as AuthUser;
use App\Models\PemasanganEndUser;
use Illuminate\Auth\Access\HandlesAuthorization;

class PemasanganEndUserPolicy
{
    use HandlesAuthorization;
    
    public function viewAny(AuthUser $authUser): bool
    {
        return $authUser->can('ViewAny:PemasanganEndUser');
    }

    public function view(AuthUser $authUser, PemasanganEndUser $pemasanganEndUser): bool
    {
        return $authUser->can('View:PemasanganEndUser');
    }

    public function create(AuthUser $authUser): bool
    {
        return $authUser->can('Create:PemasanganEndUser');
    }

    public function update(AuthUser $authUser, PemasanganEndUser $pemasanganEndUser): bool
    {
        return $authUser->can('Update:PemasanganEndUser');
    }

    public function delete(AuthUser $authUser, PemasanganEndUser $pemasanganEndUser): bool
    {
        return $authUser->can('Delete:PemasanganEndUser');
    }

    public function deleteAny(AuthUser $authUser): bool
    {
        return $authUser->can('DeleteAny:PemasanganEndUser');
    }

    public function restore(AuthUser $authUser, PemasanganEndUser $pemasanganEndUser): bool
    {
        return $authUser->can('Restore:PemasanganEndUser');
    }

    public function forceDelete(AuthUser $authUser, PemasanganEndUser $pemasanganEndUser): bool
    {
        return $authUser->can('ForceDelete:PemasanganEndUser');
    }

    public function forceDeleteAny(AuthUser $authUser): bool
    {
        return $authUser->can('ForceDeleteAny:PemasanganEndUser');
    }

    public function restoreAny(AuthUser $authUser): bool
    {
        return $authUser->can('RestoreAny:PemasanganEndUser');
    }

    public function replicate(AuthUser $authUser, PemasanganEndUser $pemasanganEndUser): bool
    {
        return $authUser->can('Replicate:PemasanganEndUser');
    }

    public function reorder(AuthUser $authUser): bool
    {
        return $authUser->can('Reorder:PemasanganEndUser');
    }

}