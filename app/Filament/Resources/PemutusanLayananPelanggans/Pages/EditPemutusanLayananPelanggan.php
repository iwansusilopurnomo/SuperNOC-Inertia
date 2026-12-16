<?php

namespace App\Filament\Resources\PemutusanLayananPelanggans\Pages;

use App\Filament\Resources\PemutusanLayananPelanggans\PemutusanLayananPelangganResource;
use Filament\Actions\DeleteAction;
use Filament\Resources\Pages\EditRecord;

class EditPemutusanLayananPelanggan extends EditRecord
{
    protected static string $resource = PemutusanLayananPelangganResource::class;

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
