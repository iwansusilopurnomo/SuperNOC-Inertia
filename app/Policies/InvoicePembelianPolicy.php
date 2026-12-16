<?php

declare(strict_types=1);

namespace App\Policies;

use Illuminate\Foundation\Auth\User as AuthUser;
use App\Models\InvoicePembelian;
use Illuminate\Auth\Access\HandlesAuthorization;

class InvoicePembelianPolicy
{
    use HandlesAuthorization;
    
    public function viewAny(AuthUser $authUser): bool
    {
        return $authUser->can('ViewAny:InvoicePembelian');
    }

    public function view(AuthUser $authUser, InvoicePembelian $invoicePembelian): bool
    {
        return $authUser->can('View:InvoicePembelian');
    }

    public function create(AuthUser $authUser): bool
    {
        return $authUser->can('Create:InvoicePembelian');
    }

    public function update(AuthUser $authUser, InvoicePembelian $invoicePembelian): bool
    {
        return $authUser->can('Update:InvoicePembelian');
    }

    public function delete(AuthUser $authUser, InvoicePembelian $invoicePembelian): bool
    {
        return $authUser->can('Delete:InvoicePembelian');
    }

    public function deleteAny(AuthUser $authUser): bool
    {
        return $authUser->can('DeleteAny:InvoicePembelian');
    }

    public function restore(AuthUser $authUser, InvoicePembelian $invoicePembelian): bool
    {
        return $authUser->can('Restore:InvoicePembelian');
    }

    public function forceDelete(AuthUser $authUser, InvoicePembelian $invoicePembelian): bool
    {
        return $authUser->can('ForceDelete:InvoicePembelian');
    }

    public function forceDeleteAny(AuthUser $authUser): bool
    {
        return $authUser->can('ForceDeleteAny:InvoicePembelian');
    }

    public function restoreAny(AuthUser $authUser): bool
    {
        return $authUser->can('RestoreAny:InvoicePembelian');
    }

    public function replicate(AuthUser $authUser, InvoicePembelian $invoicePembelian): bool
    {
        return $authUser->can('Replicate:InvoicePembelian');
    }

    public function reorder(AuthUser $authUser): bool
    {
        return $authUser->can('Reorder:InvoicePembelian');
    }

}