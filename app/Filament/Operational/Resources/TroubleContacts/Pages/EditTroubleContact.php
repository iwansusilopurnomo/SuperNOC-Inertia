<?php

namespace App\Filament\Operational\Resources\TroubleContacts\Pages;

use App\Filament\Operational\Resources\TroubleContacts\TroubleContactResource;
use Filament\Actions\DeleteAction;
use Filament\Resources\Pages\EditRecord;

class EditTroubleContact extends EditRecord
{
    protected static string $resource = TroubleContactResource::class;

    protected function getHeaderActions(): array
    {
        return [
            DeleteAction::make(),
        ];
    }
}
