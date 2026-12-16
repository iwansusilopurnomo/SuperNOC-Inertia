<?php

namespace App\Filament\Resources\DataOTBS\Pages;

use App\Filament\Resources\DataOTBS\DataOTBResource;
// use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;

class ListDataOTBS extends ListRecords
{
    protected static string $resource = DataOTBResource::class;

    protected function getHeaderActions(): array
    {
        return [
            // CreateAction::make(),
        ];
    }
}
