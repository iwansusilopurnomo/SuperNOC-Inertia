<?php

namespace App\Filament\Operational\Resources\TroubleCompanies\Pages;

use App\Filament\Operational\Resources\TroubleCompanies\TroubleCompanyResource;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;

class ListTroubleCompanies extends ListRecords
{
    protected static string $resource = TroubleCompanyResource::class;

    protected function getHeaderActions(): array
    {
        return [
            // CreateAction::make(),
        ];
    }
}
