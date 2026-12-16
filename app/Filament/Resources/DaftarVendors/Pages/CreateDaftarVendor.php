<?php

namespace App\Filament\Resources\DaftarVendors\Pages;

use App\Filament\Resources\DaftarVendors\DaftarVendorResource;
use Filament\Resources\Pages\CreateRecord;

class CreateDaftarVendor extends CreateRecord
{
    protected static string $resource = DaftarVendorResource::class;

    protected function getRedirectUrl(): string
    {
        return $this->getResource()::getUrl('index');
    }
}
