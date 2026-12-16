<?php

namespace App\Filament\Resources\DataOTBS\Pages;

use App\Filament\Resources\DataOTBS\DataOTBResource;
use Filament\Resources\Pages\CreateRecord;

class CreateDataOTB extends CreateRecord
{
    protected static string $resource = DataOTBResource::class;

    protected function getRedirectUrl(): string
    {
        return $this->getResource()::getUrl('index');
    }
}
