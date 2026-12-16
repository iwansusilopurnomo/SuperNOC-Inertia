<?php

namespace App\Filament\Resources\DataInterkoneksis\Pages;

use App\Filament\Resources\DataInterkoneksis\DataInterkoneksiResource;
use Filament\Resources\Pages\CreateRecord;

class CreateDataInterkoneksi extends CreateRecord
{
    protected static string $resource = DataInterkoneksiResource::class;

    protected function getRedirectUrl(): string
    {
        return $this->getResource()::getUrl('index');
    }
}
