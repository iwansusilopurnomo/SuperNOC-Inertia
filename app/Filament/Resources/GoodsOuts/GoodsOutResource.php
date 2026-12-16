<?php

namespace App\Filament\Resources\GoodsOuts;

use App\Filament\Resources\GoodsOuts\Pages\CreateGoodsOut;
use App\Filament\Resources\GoodsOuts\Pages\EditGoodsOut;
use App\Filament\Resources\GoodsOuts\Pages\ListGoodsOuts;
use App\Filament\Resources\GoodsOuts\Schemas\GoodsOutForm;
use App\Filament\Resources\GoodsOuts\Tables\GoodsOutsTable;
use App\Models\GoodsOut;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;

class GoodsOutResource extends Resource
{
    protected static ?string $model = GoodsOut::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedDocumentArrowUp;

    public static function getNavigationGroup(): ?string
    {
        return 'Data Center';
    }

    protected static ?string $navigationLabel = 'Surat Keluar Barang';

    protected static ?string $pluralModelLabel = 'Surat Keluar Barang';

    protected static ?string $modelLabel = 'Surat Keluar Barang';

    protected static ?string $slug = 'surat-keluar-barang';

    public static function form(Schema $schema): Schema
    {
        return GoodsOutForm::configure($schema);
    }

    public static function table(Table $table): Table
    {
        return GoodsOutsTable::configure($table);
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
            'index' => ListGoodsOuts::route('/'),
            'create' => CreateGoodsOut::route('/create'),
            'edit' => EditGoodsOut::route('/{record}/edit'),
        ];
    }
}
