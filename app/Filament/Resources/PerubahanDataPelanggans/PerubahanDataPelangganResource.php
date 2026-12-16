<?php

namespace App\Filament\Resources\PerubahanDataPelanggans;

use App\Filament\Resources\PerubahanDataPelanggans\Pages\CreatePerubahanDataPelanggan;
use App\Filament\Resources\PerubahanDataPelanggans\Pages\EditPerubahanDataPelanggan;
use App\Filament\Resources\PerubahanDataPelanggans\Pages\ListPerubahanDataPelanggans;
use App\Filament\Resources\PerubahanDataPelanggans\Pages\ViewPerubahanDataPelanggan;
use App\Filament\Resources\PerubahanDataPelanggans\Schemas\PerubahanDataPelangganForm;
use App\Filament\Resources\PerubahanDataPelanggans\Tables\PerubahanDataPelanggansTable;
use App\Models\PerubahanDataPelanggan;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;

class PerubahanDataPelangganResource extends Resource
{
    protected static ?string $model = PerubahanDataPelanggan::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedDocumentText;
    
    protected static ?string $slug = 'perubahan-data-pelanggan';

    protected static ?string $navigationLabel = 'Form Perubahan Data';

    public static function getNavigationGroup(): ?string
    {
        return 'Request List';
    }

    public static function form(Schema $schema): Schema
    {
        return PerubahanDataPelangganForm::configure($schema);
    }

    public static function table(Table $table): Table
    {
        return PerubahanDataPelanggansTable::configure($table);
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
            'index' => ListPerubahanDataPelanggans::route('/'),
            'create' => CreatePerubahanDataPelanggan::route('/create'),
            'view' => ViewPerubahanDataPelanggan::route('/{record}'),
            'edit' => EditPerubahanDataPelanggan::route('/{record}/edit'),
        ];
    }
}
