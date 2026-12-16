<?php

namespace App\Filament\Resources\DataInterkoneksis\Pages;

use App\Filament\Resources\DataInterkoneksis\DataInterkoneksiResource;
use Filament\Actions\DeleteAction;
use Filament\Resources\Pages\EditRecord;

class EditDataInterkoneksi extends EditRecord
{
    protected static string $resource = DataInterkoneksiResource::class;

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
