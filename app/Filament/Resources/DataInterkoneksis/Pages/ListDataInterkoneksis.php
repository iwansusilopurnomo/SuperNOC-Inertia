<?php

namespace App\Filament\Resources\DataInterkoneksis\Pages;

use App\Filament\Resources\DataInterkoneksis\DataInterkoneksiResource;
// use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;

class ListDataInterkoneksis extends ListRecords
{
    protected static string $resource = DataInterkoneksiResource::class;

    protected function getHeaderActions(): array
    {
        return [
            // CreateAction::make(),
        ];
    }
}
