<?php

namespace App\Filament\Resources\DaftarVendors\Pages;

use App\Filament\Resources\DaftarVendors\DaftarVendorResource;
// use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;

class ListDaftarVendors extends ListRecords
{
    protected static string $resource = DaftarVendorResource::class;

    protected function getHeaderActions(): array
    {
        return [
            // CreateAction::make(),
        ];
    }
}
