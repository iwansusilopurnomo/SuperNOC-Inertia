<?php

namespace App\Filament\Resources\PemutusanLayananPelanggans\Pages;

use App\Filament\Resources\PemutusanLayananPelanggans\PemutusanLayananPelangganResource;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;

class ListPemutusanLayananPelanggans extends ListRecords
{
    protected static string $resource = PemutusanLayananPelangganResource::class;

    protected function getHeaderActions(): array
    {
        return [
            // CreateAction::make(),
        ];
    }
}
