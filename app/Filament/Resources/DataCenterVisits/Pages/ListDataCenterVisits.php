<?php

namespace App\Filament\Resources\DataCenterVisits\Pages;

use App\Filament\Resources\DataCenterVisits\DataCenterVisitResource;
// use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;

class ListDataCenterVisits extends ListRecords
{
    protected static string $resource = DataCenterVisitResource::class;

    protected function getHeaderActions(): array
    {
        return [
            // CreateAction::make(),
        ];
    }
}
