<?php

namespace App\Filament\Resources\DataBarangKeluars\Pages;

use App\Filament\Resources\DataBarangKeluars\DataBarangKeluarResource;
// use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;

class ListDataBarangKeluars extends ListRecords
{
    protected static string $resource = DataBarangKeluarResource::class;

    protected function getHeaderActions(): array
    {
        return [
            // CreateAction::make(),
        ];
    }
}
