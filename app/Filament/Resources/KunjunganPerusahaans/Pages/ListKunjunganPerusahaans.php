<?php

namespace App\Filament\Resources\KunjunganPerusahaans\Pages;

use App\Filament\Resources\KunjunganPerusahaans\KunjunganPerusahaanResource;
// use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;

class ListKunjunganPerusahaans extends ListRecords
{
    protected static string $resource = KunjunganPerusahaanResource::class;

    protected function getHeaderActions(): array
    {
        return [
            // CreateAction::make(),
        ];
    }
}
