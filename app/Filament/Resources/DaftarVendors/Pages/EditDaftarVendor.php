<?php

namespace App\Filament\Resources\DaftarVendors\Pages;

use App\Filament\Resources\DaftarVendors\DaftarVendorResource;
use Filament\Actions\DeleteAction;
use Filament\Resources\Pages\EditRecord;

class EditDaftarVendor extends EditRecord
{
    protected static string $resource = DaftarVendorResource::class;

    protected function getHeaderActions(): array
    {
        return [
            DeleteAction::make(),
        ];
    }

    protected function getRedirectUrl(): string
    {
        return $this->getResource()::getUrl('index');
    }
}
