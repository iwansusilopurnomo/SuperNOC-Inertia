<?php

namespace App\Filament\Resources\GoodsOuts\Pages;

use App\Filament\Resources\GoodsOuts\GoodsOutResource;
use Filament\Actions\DeleteAction;
use Filament\Resources\Pages\EditRecord;

class EditGoodsOut extends EditRecord
{
    protected static string $resource = GoodsOutResource::class;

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
