<?php

namespace App\Filament\Resources\Kwitansis\Pages;

use App\Filament\Resources\Kwitansis\KwitansiResource;
use Filament\Resources\Pages\CreateRecord;

class CreateKwitansi extends CreateRecord
{
    protected static string $resource = KwitansiResource::class;

    protected function getRedirectUrl(): string
    {
        return $this->getResource()::getUrl('index');
    }
}
