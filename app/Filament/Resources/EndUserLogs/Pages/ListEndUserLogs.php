<?php

namespace App\Filament\Resources\EndUserLogs\Pages;

use App\Filament\Resources\EndUserLogs\EndUserLogResource;
// use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;

class ListEndUserLogs extends ListRecords
{
    protected static string $resource = EndUserLogResource::class;

    protected function getHeaderActions(): array
    {
        return [
            // CreateAction::make(),
        ];
    }
}
