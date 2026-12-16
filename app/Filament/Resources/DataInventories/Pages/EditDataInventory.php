<?php

namespace App\Filament\Resources\DataInventories\Pages;

use App\Filament\Resources\DataInventories\DataInventoryResource;
use Filament\Actions\DeleteAction;
use Filament\Resources\Pages\EditRecord;

class EditDataInventory extends EditRecord
{
    protected static string $resource = DataInventoryResource::class;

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
