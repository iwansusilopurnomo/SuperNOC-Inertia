<?php

namespace App\Filament\Resources\DataBarangKeluars\Pages;

use App\Filament\Resources\DataBarangKeluars\DataBarangKeluarResource;
use Filament\Actions\DeleteAction;
use Filament\Resources\Pages\EditRecord;

class EditDataBarangKeluar extends EditRecord
{
    protected static string $resource = DataBarangKeluarResource::class;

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
