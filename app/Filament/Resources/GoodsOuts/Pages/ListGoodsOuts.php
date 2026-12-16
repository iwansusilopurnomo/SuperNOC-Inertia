<?php

namespace App\Filament\Resources\GoodsOuts\Pages;

use App\Filament\Resources\GoodsOuts\GoodsOutResource;
use Filament\Resources\Pages\ListRecords;

class ListGoodsOuts extends ListRecords
{
    protected static string $resource = GoodsOutResource::class;

    protected function getHeaderActions(): array
    {
        return [
            //
        ];
    }
}
