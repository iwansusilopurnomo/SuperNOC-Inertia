<?php

namespace App\Filament\Operational\Resources\TroubleContacts\Pages;

use App\Filament\Operational\Resources\TroubleContacts\TroubleContactResource;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;

class ListTroubleContacts extends ListRecords
{
    protected static string $resource = TroubleContactResource::class;

    protected function getHeaderActions(): array
    {
        return [
            // CreateAction::make(),
        ];
    }
}
