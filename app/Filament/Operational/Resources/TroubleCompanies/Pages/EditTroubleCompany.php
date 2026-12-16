<?php

namespace App\Filament\Operational\Resources\TroubleCompanies\Pages;

use App\Filament\Operational\Resources\TroubleCompanies\Schemas\TroubleCompanyForm;
use App\Filament\Operational\Resources\TroubleCompanies\TroubleCompanyResource;
use BackedEnum;
use Filament\Actions\DeleteAction;
use Filament\Actions\ViewAction;
use Filament\Resources\Pages\EditRecord;
use Filament\Schemas\Schema;

class EditTroubleCompany extends EditRecord
{
    protected static string $resource = TroubleCompanyResource::class;

    protected static ?string $navigationLabel = 'Detail';

    protected static string|BackedEnum|null $navigationIcon = 'tabler-info-circle';

    protected static ?string $title = 'Update Data';

    public function form(Schema $schema): Schema
    {
        return TroubleCompanyForm::configure($schema, withProcedures: false);
    }

    /**
     * Prosedur punya editor sendiri (modal "Ubah Prosedur & Urutan" di halaman detail).
     */
    public function getRelationManagers(): array
    {
        return [];
    }

    protected function getHeaderActions(): array
    {
        return [
            ViewAction::make(),
            DeleteAction::make(),
        ];
    }

    protected function afterSave(): void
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
