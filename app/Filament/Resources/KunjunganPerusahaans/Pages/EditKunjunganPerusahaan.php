<?php

namespace App\Filament\Resources\KunjunganPerusahaans\Pages;

use App\Filament\Resources\KunjunganPerusahaans\KunjunganPerusahaanResource;
// use Filament\Actions\DeleteAction;
use Filament\Resources\Pages\EditRecord;

class EditKunjunganPerusahaan extends EditRecord
{
    protected static string $resource = KunjunganPerusahaanResource::class;

    protected function getHeaderActions(): array
    {
        return [
            // DeleteAction::make(),
        ];
    }

    protected function getRedirectUrl(): string
    {
        return $this->getResource()::getUrl('index');
    }
}
