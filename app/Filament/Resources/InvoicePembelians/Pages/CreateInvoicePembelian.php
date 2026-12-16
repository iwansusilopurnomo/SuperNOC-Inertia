<?php

namespace App\Filament\Resources\InvoicePembelians\Pages;

use App\Filament\Resources\InvoicePembelians\InvoicePembelianResource;
use Filament\Resources\Pages\CreateRecord;

class CreateInvoicePembelian extends CreateRecord
{
    protected static string $resource = InvoicePembelianResource::class;

    protected function getRedirectUrl(): string
    {
        return $this->getResource()::getUrl('index');
    }
}
