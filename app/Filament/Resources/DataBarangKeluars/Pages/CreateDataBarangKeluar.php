<?php

namespace App\Filament\Resources\DataBarangKeluars\Pages;

use App\Filament\Resources\DataBarangKeluars\DataBarangKeluarResource;
use Filament\Resources\Pages\CreateRecord;

class CreateDataBarangKeluar extends CreateRecord
{
    protected static string $resource = DataBarangKeluarResource::class;

    protected function getRedirectUrl(): string
    {
        return $this->getResource()::getUrl('index');
    }
}
