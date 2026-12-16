<?php

namespace App\Filament\Resources\DaftarMetros\Pages;

use App\Filament\Resources\DaftarMetros\DaftarMetroResource;
use Filament\Resources\Pages\CreateRecord;

class CreateDaftarMetro extends CreateRecord
{
    protected static string $resource = DaftarMetroResource::class;

    protected function getRedirectUrl(): string
    {
        return $this->getResource()::getUrl('index');
    }
}
