<?php

namespace App\Filament\Resources\KunjunganPerusahaans;

use App\Filament\Resources\KunjunganPerusahaans\Pages\CreateKunjunganPerusahaan;
use App\Filament\Resources\KunjunganPerusahaans\Pages\EditKunjunganPerusahaan;
use App\Filament\Resources\KunjunganPerusahaans\Pages\ListKunjunganPerusahaans;
use App\Filament\Resources\KunjunganPerusahaans\Schemas\KunjunganPerusahaanForm;
use App\Filament\Resources\KunjunganPerusahaans\Tables\KunjunganPerusahaansTable;
use App\Models\KunjunganPerusahaan;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;

class KunjunganPerusahaanResource extends Resource
{
    protected static ?string $model = KunjunganPerusahaan::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedBuildingOffice;

    public static function getNavigationGroup(): ?string
    {
        return 'Request List';
    }

    protected static ?string $navigationLabel = 'Kunjungan Perusahaan';

    protected static ?string $slug = 'kunjungan-perusahaan';

    public static function form(Schema $schema): Schema
    {
        return KunjunganPerusahaanForm::configure($schema);
    }

    public static function table(Table $table): Table
    {
        return KunjunganPerusahaansTable::configure($table);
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
            'index' => ListKunjunganPerusahaans::route('/'),
            'create' => CreateKunjunganPerusahaan::route('/create'),
            'edit' => EditKunjunganPerusahaan::route('/{record}/edit'),
        ];
    }
}
