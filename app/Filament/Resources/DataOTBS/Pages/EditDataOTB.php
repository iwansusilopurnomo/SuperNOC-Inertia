<?php

namespace App\Filament\Resources\DataOTBS\Pages;

use App\Filament\Resources\DataOTBS\DataOTBResource;
use Filament\Actions\DeleteAction;
use Filament\Resources\Pages\EditRecord;

class EditDataOTB extends EditRecord
{
    protected static string $resource = DataOTBResource::class;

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
