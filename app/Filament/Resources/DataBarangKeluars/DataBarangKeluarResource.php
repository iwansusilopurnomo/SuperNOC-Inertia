<?php

namespace App\Filament\Resources\DataBarangKeluars;

use App\Filament\Resources\DataBarangKeluars\Pages\CreateDataBarangKeluar;
use App\Filament\Resources\DataBarangKeluars\Pages\EditDataBarangKeluar;
use App\Filament\Resources\DataBarangKeluars\Pages\ListDataBarangKeluars;
use App\Filament\Resources\DataBarangKeluars\Pages\ViewDataBarangKeluar;
use App\Filament\Resources\DataBarangKeluars\Schemas\DataBarangKeluarForm;
use App\Filament\Resources\DataBarangKeluars\Tables\DataBarangKeluarsTable;
use App\Models\DataBarangKeluar;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;

class DataBarangKeluarResource extends Resource
{
    protected static ?string $model = DataBarangKeluar::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedTruck;

    protected static ?string $recordTitleAttribute = 'tujuan_perangkat';

    public static function getNavigationGroup(): ?string
    {
        return 'Data Inventory';
    }

    protected static ?int $navigationSort = 2;

    protected static ?string $navigationLabel = 'Data Barang Keluar';

    protected static ?string $pluralModelLabel = 'Daftar Barang Keluar';

    protected static ?string $modelLabel = 'Barang Keluar';

    protected static ?string $slug = 'data-barang-keluar';

    public static function form(Schema $schema): Schema
    {
        return DataBarangKeluarForm::configure($schema);
    }

    public static function table(Table $table): Table
    {
        return DataBarangKeluarsTable::configure($table);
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
            'index' => ListDataBarangKeluars::route('/'),
            'create' => CreateDataBarangKeluar::route('/create'),
            'edit' => EditDataBarangKeluar::route('/{record}/edit'),
            'view' => ViewDataBarangKeluar::route('/{record}'),
        ];
    }
}
