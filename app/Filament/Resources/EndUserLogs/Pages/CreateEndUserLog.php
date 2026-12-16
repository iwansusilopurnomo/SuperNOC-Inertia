<?php

namespace App\Filament\Resources\EndUserLogs\Pages;

use App\Filament\Resources\EndUserLogs\EndUserLogResource;
use Filament\Resources\Pages\CreateRecord;

class CreateEndUserLog extends CreateRecord
{
    protected static string $resource = EndUserLogResource::class;

    protected function getRedirectUrl(): string
    {
        return $this->getResource()::getUrl('index');
    }
}
