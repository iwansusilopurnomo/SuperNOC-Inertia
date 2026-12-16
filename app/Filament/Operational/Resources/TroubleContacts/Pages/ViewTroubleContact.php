<?php

namespace App\Filament\Operational\Resources\TroubleContacts\Pages;

use App\Filament\Operational\Resources\TroubleContacts\TroubleContactResource;
use BackedEnum;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Resources\Pages\ViewRecord;

class ViewTroubleContact extends ViewRecord
{
    protected static string $resource = TroubleContactResource::class;

    protected static ?string $navigationLabel = 'Detail';

    protected static string|BackedEnum|null $navigationIcon = 'tabler-eye';

    protected function getHeaderActions(): array
    {
        return [
            EditAction::make(),
            DeleteAction::make(),
        ];
    }
}
