<?php

namespace App\Filament\Resources\GoodsIns\Pages;

use App\Filament\Resources\GoodsIns\GoodsInResource;
use Filament\Resources\Pages\CreateRecord;

class CreateGoodsIn extends CreateRecord
{
    protected static string $resource = GoodsInResource::class;

    protected function getRedirectUrl(): string
    {
        return $this->getResource()::getUrl('index');
    }
}
