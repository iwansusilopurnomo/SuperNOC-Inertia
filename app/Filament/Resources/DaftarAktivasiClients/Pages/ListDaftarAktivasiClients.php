<?php

namespace App\Filament\Resources\DaftarAktivasiClients\Pages;

use App\Filament\Resources\DaftarAktivasiClients\DaftarAktivasiClientResource;
// use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;

class ListDaftarAktivasiClients extends ListRecords
{
    protected static string $resource = DaftarAktivasiClientResource::class;

    protected function getHeaderActions(): array
    {
        return [
            // CreateAction::make(),
        ];
    }
}
