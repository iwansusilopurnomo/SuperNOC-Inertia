<?php

namespace App\Filament\Resources\Kwitansis\Pages;

use App\Filament\Resources\Kwitansis\KwitansiResource;
use Filament\Resources\Pages\ListRecords;

class ListKwitansis extends ListRecords
{
    protected static string $resource = KwitansiResource::class;

    protected function getHeaderActions(): array
    {
        return [
            //
        ];
    }
}
