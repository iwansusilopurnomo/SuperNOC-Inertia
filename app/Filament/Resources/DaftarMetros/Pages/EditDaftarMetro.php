<?php

namespace App\Filament\Resources\DaftarMetros\Pages;

use App\Filament\Resources\DaftarMetros\DaftarMetroResource;
use Filament\Actions\DeleteAction;
use Filament\Resources\Pages\EditRecord;

class EditDaftarMetro extends EditRecord
{
    protected static string $resource = DaftarMetroResource::class;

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
