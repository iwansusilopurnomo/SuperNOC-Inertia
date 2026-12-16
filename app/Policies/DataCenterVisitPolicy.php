<?php

declare(strict_types=1);

namespace App\Policies;

use Illuminate\Foundation\Auth\User as AuthUser;
use App\Models\DataCenterVisit;
use Illuminate\Auth\Access\HandlesAuthorization;

class DataCenterVisitPolicy
{
    use HandlesAuthorization;
    
    public function viewAny(AuthUser $authUser): bool
    {
        return $authUser->can('ViewAny:DataCenterVisit');
    }

    public function view(AuthUser $authUser, DataCenterVisit $dataCenterVisit): bool
    {
        return $authUser->can('View:DataCenterVisit');
    }

    public function create(AuthUser $authUser): bool
    {
        return $authUser->can('Create:DataCenterVisit');
    }

    public function update(AuthUser $authUser, DataCenterVisit $dataCenterVisit): bool
    {
        return $authUser->can('Update:DataCenterVisit');
    }

    public function delete(AuthUser $authUser, DataCenterVisit $dataCenterVisit): bool
    {
        return $authUser->can('Delete:DataCenterVisit');
    }

    public function deleteAny(AuthUser $authUser): bool
    {
        return $authUser->can('DeleteAny:DataCenterVisit');
    }

    public function restore(AuthUser $authUser, DataCenterVisit $dataCenterVisit): bool
    {
        return $authUser->can('Restore:DataCenterVisit');
    }

    public function forceDelete(AuthUser $authUser, DataCenterVisit $dataCenterVisit): bool
    {
        return $authUser->can('ForceDelete:DataCenterVisit');
    }

    public function forceDeleteAny(AuthUser $authUser): bool
    {
        return $authUser->can('ForceDeleteAny:DataCenterVisit');
    }

    public function restoreAny(AuthUser $authUser): bool
    {
        return $authUser->can('RestoreAny:DataCenterVisit');
    }

    public function replicate(AuthUser $authUser, DataCenterVisit $dataCenterVisit): bool
    {
        return $authUser->can('Replicate:DataCenterVisit');
    }

    public function reorder(AuthUser $authUser): bool
    {
        return $authUser->can('Reorder:DataCenterVisit');
    }

}