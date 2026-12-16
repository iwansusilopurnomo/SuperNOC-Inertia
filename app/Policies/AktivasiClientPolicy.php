<?php

declare(strict_types=1);

namespace App\Policies;

use Illuminate\Foundation\Auth\User as AuthUser;
use App\Models\AktivasiClient;
use Illuminate\Auth\Access\HandlesAuthorization;

class AktivasiClientPolicy
{
    use HandlesAuthorization;
    
    public function viewAny(AuthUser $authUser): bool
    {
        return $authUser->can('ViewAny:AktivasiClient');
    }

    public function view(AuthUser $authUser, AktivasiClient $aktivasiClient): bool
    {
        return $authUser->can('View:AktivasiClient');
    }

    public function create(AuthUser $authUser): bool
    {
        return $authUser->can('Create:AktivasiClient');
    }

    public function update(AuthUser $authUser, AktivasiClient $aktivasiClient): bool
    {
        return $authUser->can('Update:AktivasiClient');
    }

    public function delete(AuthUser $authUser, AktivasiClient $aktivasiClient): bool
    {
        return $authUser->can('Delete:AktivasiClient');
    }

    public function deleteAny(AuthUser $authUser): bool
    {
        return $authUser->can('DeleteAny:AktivasiClient');
    }

    public function restore(AuthUser $authUser, AktivasiClient $aktivasiClient): bool
    {
        return $authUser->can('Restore:AktivasiClient');
    }

    public function forceDelete(AuthUser $authUser, AktivasiClient $aktivasiClient): bool
    {
        return $authUser->can('ForceDelete:AktivasiClient');
    }

    public function forceDeleteAny(AuthUser $authUser): bool
    {
        return $authUser->can('ForceDeleteAny:AktivasiClient');
    }

    public function restoreAny(AuthUser $authUser): bool
    {
        return $authUser->can('RestoreAny:AktivasiClient');
    }

    public function replicate(AuthUser $authUser, AktivasiClient $aktivasiClient): bool
    {
        return $authUser->can('Replicate:AktivasiClient');
    }

    public function reorder(AuthUser $authUser): bool
    {
        return $authUser->can('Reorder:AktivasiClient');
    }

}