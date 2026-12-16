<?php

namespace App\Filament\Resources\PemasanganEndUsers\Pages;

use App\Filament\Resources\PemasanganEndUsers\PemasanganEndUserResource;
use Filament\Resources\Pages\CreateRecord;

class CreatePemasanganEndUser extends CreateRecord
{
    protected static string $resource = PemasanganEndUserResource::class;

    protected function getRedirectUrl(): string
    {
        return $this->getResource()::getUrl('index');
    }
}
