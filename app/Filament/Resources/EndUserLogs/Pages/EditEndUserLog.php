<?php

namespace App\Filament\Resources\EndUserLogs\Pages;

use App\Filament\Resources\EndUserLogs\EndUserLogResource;
use Filament\Actions\DeleteAction;
use Filament\Resources\Pages\EditRecord;

class EditEndUserLog extends EditRecord
{
    protected static string $resource = EndUserLogResource::class;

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
