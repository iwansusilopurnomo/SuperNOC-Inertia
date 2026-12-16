<?php

namespace App\Filament\Resources\PemasanganEndUsers\Pages;

use App\Filament\Resources\PemasanganEndUsers\PemasanganEndUserResource;
// use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;

class ListPemasanganEndUsers extends ListRecords
{
    protected static string $resource = PemasanganEndUserResource::class;

    protected function getHeaderActions(): array
    {
        return [
            // CreateAction::make(),
        ];
    }
}
