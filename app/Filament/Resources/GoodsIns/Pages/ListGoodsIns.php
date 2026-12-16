<?php

namespace App\Filament\Resources\GoodsIns\Pages;

use App\Filament\Resources\GoodsIns\GoodsInResource;
// use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;

class ListGoodsIns extends ListRecords
{
    protected static string $resource = GoodsInResource::class;

    protected function getHeaderActions(): array
    {
        return [
            // CreateAction::make(),
        ];
    }
}
