<?php

namespace App\Filament\Operational\Resources\TroubleCompanies\Pages;

use App\Filament\Operational\Resources\TroubleCompanies\TroubleCompanyResource;
use BackedEnum;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Resources\Pages\ViewRecord;

class ViewTroubleCompany extends ViewRecord
{
    protected static string $resource = TroubleCompanyResource::class;

    protected static ?string $navigationLabel = 'Detail';

    protected static string|BackedEnum|null $navigationIcon = 'tabler-eye';

    public function getMaxContentWidth(): string
    {
        return 'full';
    }

    protected function getHeaderActions(): array
    {
        return [
            EditAction::make(),
            DeleteAction::make(),
        ];
    }
}
