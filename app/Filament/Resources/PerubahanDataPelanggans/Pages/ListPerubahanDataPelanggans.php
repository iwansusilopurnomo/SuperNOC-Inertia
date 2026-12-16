<?php

namespace App\Filament\Resources\PerubahanDataPelanggans\Pages;

use App\Filament\Resources\PerubahanDataPelanggans\PerubahanDataPelangganResource;
// use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;

class ListPerubahanDataPelanggans extends ListRecords
{
    protected static string $resource = PerubahanDataPelangganResource::class;

    protected function getHeaderActions(): array
    {
        return [
            // CreateAction::make(),
        ];
    }
}
