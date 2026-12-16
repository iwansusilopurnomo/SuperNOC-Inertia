<?php

namespace App\Filament\Resources\DaftarMetros;

// use App\Filament\Resources\DaftarMetros\Pages\CreateDaftarMetro;
// use App\Filament\Resources\DaftarMetros\Pages\EditDaftarMetro;
use App\Filament\Resources\DaftarMetros\Pages\ListDaftarMetros;
use App\Filament\Resources\DaftarMetros\Schemas\DaftarMetroForm;
use App\Filament\Resources\DaftarMetros\Tables\DaftarMetrosTable;
use App\Models\DaftarMetro;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;

class DaftarMetroResource extends Resource
{
    protected static ?string $model = DaftarMetro::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedBuildingOffice2;

    public static function getNavigationGroup(): ?string
    {
        return 'Client Management';
    }

    protected static ?int $navigationSort = 6;

    protected static ?string $navigationLabel = 'Daftar Metro';

    protected static ?string $pluralModelLabel = 'Daftar Metro';

    protected static ?string $modelLabel = 'Daftar Metro';

    protected static ?string $slug = 'daftar-metro';

    public static function form(Schema $schema): Schema
    {
        return DaftarMetroForm::configure($schema);
    }

    public static function table(Table $table): Table
    {
        return DaftarMetrosTable::configure($table);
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
            'index' => ListDaftarMetros::route('/'),
            // 'create' => CreateDaftarMetro::route('/create'),
            // 'edit' => EditDaftarMetro::route('/{record}/edit'),
        ];
    }
}
