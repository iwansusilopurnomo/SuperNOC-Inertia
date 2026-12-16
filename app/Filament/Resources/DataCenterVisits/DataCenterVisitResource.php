<?php

namespace App\Filament\Resources\DataCenterVisits;

use App\Filament\Resources\DataCenterVisits\Pages\CreateDataCenterVisit;
use App\Filament\Resources\DataCenterVisits\Pages\EditDataCenterVisit;
use App\Filament\Resources\DataCenterVisits\Pages\ListDataCenterVisits;
use App\Filament\Resources\DataCenterVisits\Schemas\DataCenterVisitForm;
use App\Filament\Resources\DataCenterVisits\Tables\DataCenterVisitsTable;
use App\Models\DataCenterVisit;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;

class DataCenterVisitResource extends Resource
{
    protected static ?string $model = DataCenterVisit::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedDocumentText;

    public static function getNavigationGroup(): ?string
    {
        return 'Data Center';
    }

    protected static ?int $navigationSort = 3;

    protected static ?string $navigationLabel = 'Data Center Visit';

    protected static ?string $pluralModelLabel = 'Daftar Kunjungan Data Center';

    protected static ?string $modelLabel = 'Kunjungan Data Center';

    protected static ?string $slug = 'kunjungan-data-center';
    

    public static function form(Schema $schema): Schema
    {
        return DataCenterVisitForm::configure($schema);
    }

    public static function table(Table $table): Table
    {
        return DataCenterVisitsTable::configure($table);
    }

    public static function getRelations(): array
    {
        return [
            //
        ];
    }

    public static function getPages(): array
    {
        return [
            'index' => ListDataCenterVisits::route('/'),
            'create' => CreateDataCenterVisit::route('/create'),
            'edit' => EditDataCenterVisit::route('/{record}/edit'),
        ];
    }
}
