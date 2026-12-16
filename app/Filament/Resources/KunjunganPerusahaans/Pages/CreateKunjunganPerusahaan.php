<?php

namespace App\Filament\Resources\KunjunganPerusahaans\Pages;

use App\Filament\Resources\KunjunganPerusahaans\KunjunganPerusahaanResource;
use Filament\Resources\Pages\CreateRecord;

class CreateKunjunganPerusahaan extends CreateRecord
{
    protected static string $resource = KunjunganPerusahaanResource::class;

    protected function getRedirectUrl(): string
    {
        return $this->getResource()::getUrl('index');
    }
}
