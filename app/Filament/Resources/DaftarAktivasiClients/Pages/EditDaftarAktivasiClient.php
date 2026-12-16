<?php

namespace App\Filament\Resources\DaftarAktivasiClients\Pages;

use App\Filament\Resources\DaftarAktivasiClients\DaftarAktivasiClientResource;
use Filament\Actions\DeleteAction;
use Filament\Resources\Pages\EditRecord;

class EditDaftarAktivasiClient extends EditRecord
{
    protected static string $resource = DaftarAktivasiClientResource::class;

    protected function getRedirectUrl(): string
    {
        return $this->getResource()::getUrl('index');
    }

    protected function getHeaderActions(): array
    {
        return [
            DeleteAction::make(),
        ];
    }
}
