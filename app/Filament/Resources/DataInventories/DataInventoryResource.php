<?php

namespace App\Filament\Resources\DataInventories;

use App\Filament\Resources\DataInventories\Pages\CreateDataInventory;
use App\Filament\Resources\DataInventories\Pages\EditDataInventory;
use App\Filament\Resources\DataInventories\Pages\ListDataInventories;
use App\Filament\Resources\DataInventories\Schemas\DataInventoryForm;
use App\Filament\Resources\DataInventories\Tables\DataInventoriesTable;
use App\Models\DataInventory;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;

class DataInventoryResource extends Resource
{
    protected static ?string $model = DataInventory::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedArchiveBoxArrowDown;

    public static function getNavigationGroup(): ?string
    {
        return 'Data Inventory';
    }

    protected static ?int $navigationSort = 1;

    protected static ?string $navigationLabel = 'Data Barang Masuk';
    
    protected static ?string $pluralModelLabel = 'Daftar Barang Masuk';

    protected static ?string $modelLabel = 'Barang Masuk';

    protected static ?string $slug = 'data-barang-masuk';

    protected static ?string $recordTitleAttribute = 'nama_perangkat';

    public static function form(Schema $schema): Schema
    {
        return DataInventoryForm::configure($schema);
    }

    public static function table(Table $table): Table
    {
        return DataInventoriesTable::configure($table);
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
            'index' => ListDataInventories::route('/'),
            'create' => CreateDataInventory::route('/create'),
            'edit' => EditDataInventory::route('/{record}/edit'),
        ];
    }
}
