<?php

namespace App\Filament\Resources\PemasanganEndUsers\Pages;

use App\Filament\Resources\PemasanganEndUsers\PemasanganEndUserResource;
use Filament\Actions\DeleteAction;
use Filament\Resources\Pages\EditRecord;

class EditPemasanganEndUser extends EditRecord
{
    protected static string $resource = PemasanganEndUserResource::class;

    protected function getHeaderActions(): array
    {
        return [
            DeleteAction::make(),
        ];
    }

    protected function getRedirectUrl(): string
    {
        return $this->getResource()::getUrl('index');
    }
}
