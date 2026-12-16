<?php

namespace App\Filament\Operational\Resources\TroubleCompanies\Pages;

use App\Filament\Operational\Resources\TroubleCompanies\Schemas\TroubleCompanyForm;
use App\Filament\Operational\Resources\TroubleCompanies\TroubleCompanyResource;
use Filament\Resources\Pages\CreateRecord;
use Filament\Schemas\Schema;

class CreateTroubleCompany extends CreateRecord
{
    protected static string $resource = TroubleCompanyResource::class;

    public function form(Schema $schema): Schema
    {
        return TroubleCompanyForm::createSchema($schema);
    }

    public function getMaxContentWidth(): string
    {
        return 'full';
    }

    protected function getRedirectUrl(): string
    {
        return $this->getResource()::getUrl('view', ['record' => $this->getRecord()]);
    }

    protected function afterCreate(): void
    {
        $this->getRecord()->syncContacts($this->contactGroups());
    }

    /**
     * @return array<string, array<int, array{value?: ?string, name?: ?string, title?: ?string}>>
     */
    private function contactGroups(): array
    {
        return collect(['phone', 'email', 'portal'])
            ->mapWithKeys(fn (string $type): array => [$type => $this->data["{$type}_items"] ?? []])
            ->all();
    }
}
