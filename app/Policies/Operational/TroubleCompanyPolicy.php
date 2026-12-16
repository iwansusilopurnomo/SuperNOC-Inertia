<?php

declare(strict_types=1);

namespace App\Policies\Operational;

use Illuminate\Foundation\Auth\User as AuthUser;
use App\Models\Operational\TroubleCompany;
use Illuminate\Auth\Access\HandlesAuthorization;

class TroubleCompanyPolicy
{
    use HandlesAuthorization;
    
    public function viewAny(AuthUser $authUser): bool
    {
        return $authUser->can('ViewAny:TroubleCompany');
    }

    public function view(AuthUser $authUser, TroubleCompany $troubleCompany): bool
    {
        return $authUser->can('View:TroubleCompany');
    }

    public function create(AuthUser $authUser): bool
    {
        return $authUser->can('Create:TroubleCompany');
    }

    public function update(AuthUser $authUser, TroubleCompany $troubleCompany): bool
    {
        return $authUser->can('Update:TroubleCompany');
    }

    public function delete(AuthUser $authUser, TroubleCompany $troubleCompany): bool
    {
        return $authUser->can('Delete:TroubleCompany');
    }

    public function deleteAny(AuthUser $authUser): bool
    {
        return $authUser->can('DeleteAny:TroubleCompany');
    }

    public function restore(AuthUser $authUser, TroubleCompany $troubleCompany): bool
    {
        return $authUser->can('Restore:TroubleCompany');
    }

    public function forceDelete(AuthUser $authUser, TroubleCompany $troubleCompany): bool
    {
        return $authUser->can('ForceDelete:TroubleCompany');
    }

    public function forceDeleteAny(AuthUser $authUser): bool
    {
        return $authUser->can('ForceDeleteAny:TroubleCompany');
    }

    public function restoreAny(AuthUser $authUser): bool
    {
        return $authUser->can('RestoreAny:TroubleCompany');
    }

    public function replicate(AuthUser $authUser, TroubleCompany $troubleCompany): bool
    {
        return $authUser->can('Replicate:TroubleCompany');
    }

    public function reorder(AuthUser $authUser): bool
    {
        return $authUser->can('Reorder:TroubleCompany');
    }

}