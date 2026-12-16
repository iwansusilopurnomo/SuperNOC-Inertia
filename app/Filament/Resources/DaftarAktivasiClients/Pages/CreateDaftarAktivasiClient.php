<?php

namespace App\Filament\Resources\DaftarAktivasiClients\Pages;

use App\Filament\Resources\DaftarAktivasiClients\DaftarAktivasiClientResource;
use Filament\Resources\Pages\CreateRecord;

class CreateDaftarAktivasiClient extends CreateRecord
{
    protected static string $resource = DaftarAktivasiClientResource::class;

    protected function getRedirectUrl(): string
    {
        return $this->getResource()::getUrl('index');
    }
}
