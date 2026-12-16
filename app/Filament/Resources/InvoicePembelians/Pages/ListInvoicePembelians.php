<?php

namespace App\Filament\Resources\InvoicePembelians\Pages;

use App\Filament\Resources\InvoicePembelians\InvoicePembelianResource;
// use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;

class ListInvoicePembelians extends ListRecords
{
    protected static string $resource = InvoicePembelianResource::class;

    protected function getHeaderActions(): array
    {
        return [
            // CreateAction::make(),
        ];
    }
}
