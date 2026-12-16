<?php

namespace App\Filament\Resources\DaftarMetros\Pages;

use App\Filament\Resources\DaftarMetros\DaftarMetroResource;
// use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;

class ListDaftarMetros extends ListRecords
{
    protected static string $resource = DaftarMetroResource::class;

    protected function getHeaderActions(): array
    {
        return [
            // CreateAction::make(),
        ];
    }
}
