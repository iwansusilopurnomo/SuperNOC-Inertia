<?php

namespace App\Filament\Resources\Kwitansis\Pages;

use App\Filament\Resources\Kwitansis\KwitansiResource;
use Filament\Resources\Pages\EditRecord;

class EditKwitansi extends EditRecord
{
    protected static string $resource = KwitansiResource::class;

    protected function getHeaderActions(): array
    {
        return [
            //
        ];
    }

    protected function getRedirectUrl(): string
    {
        return $this->getResource()::getUrl('index');
    }
}
