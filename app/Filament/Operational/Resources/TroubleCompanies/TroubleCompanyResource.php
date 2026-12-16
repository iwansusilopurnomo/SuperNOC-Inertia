<?php

namespace App\Filament\Operational\Resources\TroubleCompanies;

use App\Filament\Operational\Resources\TroubleCompanies\Pages\CreateTroubleCompany;
use App\Filament\Operational\Resources\TroubleCompanies\Pages\EditTroubleCompany;
use App\Filament\Operational\Resources\TroubleCompanies\Pages\ListTroubleCompanies;
use App\Filament\Operational\Resources\TroubleCompanies\Pages\ViewTroubleCompany;
use App\Filament\Operational\Resources\TroubleCompanies\RelationManagers\ProceduresRelationManager;
use App\Filament\Operational\Resources\TroubleCompanies\Schemas\TroubleCompanyForm;
use App\Filament\Operational\Resources\TroubleCompanies\Schemas\TroubleCompanyInfolist;
use App\Filament\Operational\Resources\TroubleCompanies\Tables\TroubleCompaniesTable;
use App\Models\Operational\TroubleCompany;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use UnitEnum;

class TroubleCompanyResource extends Resource
{
    protected static ?string $model = TroubleCompany::class;

    protected static ?string $slug = 'procedure';

    protected static ?string $navigationLabel = 'Vendor';

    protected static ?string $modelLabel = 'Vendor';

    protected static ?string $pluralModelLabel = 'Vendor';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedExclamationTriangle;

    public static function getNavigationGroup(): ?string
    {
        return 'Support';
    }

    protected static ?int $navigationSort = 1;

    public static function getEloquentQuery(): Builder
    {
        return parent::getEloquentQuery()
            ->with('contacts')
            ->orderBy('category')
            ->orderBy('name');
    }

    public static function form(Schema $schema): Schema
    {
        return TroubleCompanyForm::configure($schema);
    }

    public static function table(Table $table): Table
    {
        return TroubleCompaniesTable::configure($table);
    }

    public static function getRelations(): array
    {
        return [
            ProceduresRelationManager::class,
        ];
    }

    public static function infolist(Schema $schema): Schema
    {
        return TroubleCompanyInfolist::configure($schema);
    }

    public static function getPages(): array
    {
        return [
            'index' => ListTroubleCompanies::route('/'),
            'create' => CreateTroubleCompany::route('/create'),
            'view' => ViewTroubleCompany::route('/{record}'),
            'edit' => EditTroubleCompany::route('/{record}/edit'),
        ];
    }
}
