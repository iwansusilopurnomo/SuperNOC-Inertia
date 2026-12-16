<?php

namespace App\Filament\Resources\GoodsOuts\Pages;

use App\Filament\Resources\GoodsOuts\GoodsOutResource;
use Filament\Resources\Pages\CreateRecord;

class CreateGoodsOut extends CreateRecord
{
    protected static string $resource = GoodsOutResource::class;

    protected function getRedirectUrl(): string
    {
        return $this->getResource()::getUrl('index');
    }
}
