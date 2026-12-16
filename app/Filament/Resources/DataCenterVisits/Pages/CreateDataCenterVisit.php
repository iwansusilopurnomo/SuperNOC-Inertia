<?php

namespace App\Filament\Resources\DataCenterVisits\Pages;

use App\Filament\Resources\DataCenterVisits\DataCenterVisitResource;
use Filament\Resources\Pages\CreateRecord;

class CreateDataCenterVisit extends CreateRecord
{
    protected static string $resource = DataCenterVisitResource::class;

    protected function mutateFormDataBeforeCreate(array $data): array
    {
        $data['status_kunjungan'] = 'pending';

        return $data;
    }

    protected function getRedirectUrl(): string
    {
        return $this->getResource()::getUrl('index');
    }
}
