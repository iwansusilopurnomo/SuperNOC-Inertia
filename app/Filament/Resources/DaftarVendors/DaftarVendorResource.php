<?php

namespace App\Filament\Resources\DaftarVendors;

use App\Filament\Resources\DaftarVendors\Pages\CreateDaftarVendor;
use App\Filament\Resources\DaftarVendors\Pages\EditDaftarVendor;
use App\Filament\Resources\DaftarVendors\Pages\ListDaftarVendors;
use App\Filament\Resources\DaftarVendors\Schemas\DaftarVendorForm;
use App\Filament\Resources\DaftarVendors\Tables\DaftarVendorsTable;
use App\Models\DaftarVendor;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;

class DaftarVendorResource extends Resource
{
    protected static ?string $model = DaftarVendor::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedBuildingOffice;

    public static function getNavigationGroup(): ?string
    {
        return 'Client Management';
    }

    protected static ?int $navigationSort = 7;

    protected static ?string $navigationLabel = 'Daftar Vendor';

    protected static ?string $pluralModelLabel = 'Manajemen Vendor';

    protected static ?string $modelLabel = 'Daftar Vendor';

    protected static ?string $slug = 'daftar-vendor';

    public static function form(Schema $schema): Schema
    {
        return DaftarVendorForm::configure($schema);
    }

    public static function table(Table $table): Table
    {
        return DaftarVendorsTable::configure($table);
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
            'index' => ListDaftarVendors::route('/'),
            'create' => CreateDaftarVendor::route('/create'),
            'edit' => EditDaftarVendor::route('/{record}/edit'),
        ];
    }
}
