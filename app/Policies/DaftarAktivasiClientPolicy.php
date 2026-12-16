<?php

declare(strict_types=1);

namespace App\Policies;

use Illuminate\Foundation\Auth\User as AuthUser;
use App\Models\DaftarAktivasiClient;
use Illuminate\Auth\Access\HandlesAuthorization;

class DaftarAktivasiClientPolicy
{
    use HandlesAuthorization;
    
    public function viewAny(AuthUser $authUser): bool
    {
        return $authUser->can('ViewAny:DaftarAktivasiClient');
    }

    public function view(AuthUser $authUser, DaftarAktivasiClient $daftarAktivasiClient): bool
    {
        return $authUser->can('View:DaftarAktivasiClient');
    }

    public function create(AuthUser $authUser): bool
    {
        return $authUser->can('Create:DaftarAktivasiClient');
    }

    public function update(AuthUser $authUser, DaftarAktivasiClient $daftarAktivasiClient): bool
    {
        return $authUser->can('Update:DaftarAktivasiClient');
    }

    public function delete(AuthUser $authUser, DaftarAktivasiClient $daftarAktivasiClient): bool
    {
        return $authUser->can('Delete:DaftarAktivasiClient');
    }

    public function deleteAny(AuthUser $authUser): bool
    {
        return $authUser->can('DeleteAny:DaftarAktivasiClient');
    }

    public function restore(AuthUser $authUser, DaftarAktivasiClient $daftarAktivasiClient): bool
    {
        return $authUser->can('Restore:DaftarAktivasiClient');
    }

    public function forceDelete(AuthUser $authUser, DaftarAktivasiClient $daftarAktivasiClient): bool
    {
        return $authUser->can('ForceDelete:DaftarAktivasiClient');
    }

    public function forceDeleteAny(AuthUser $authUser): bool
    {
        return $authUser->can('ForceDeleteAny:DaftarAktivasiClient');
    }

    public function restoreAny(AuthUser $authUser): bool
    {
        return $authUser->can('RestoreAny:DaftarAktivasiClient');
    }

    public function replicate(AuthUser $authUser, DaftarAktivasiClient $daftarAktivasiClient): bool
    {
        return $authUser->can('Replicate:DaftarAktivasiClient');
    }

    public function reorder(AuthUser $authUser): bool
    {
        return $authUser->can('Reorder:DaftarAktivasiClient');
    }

}