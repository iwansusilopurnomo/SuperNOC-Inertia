<?php

namespace App\Filament\Resources\GoodsIns;

use App\Filament\Resources\GoodsIns\Pages\CreateGoodsIn;
use App\Filament\Resources\GoodsIns\Pages\EditGoodsIn;
use App\Filament\Resources\GoodsIns\Pages\ListGoodsIns;
use App\Filament\Resources\GoodsIns\Schemas\GoodsInForm;
use App\Filament\Resources\GoodsIns\Tables\GoodsInsTable;
use App\Models\GoodsIn;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;

class GoodsInResource extends Resource
{
    protected static ?string $model = GoodsIn::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedDocumentArrowDown;

    public static function getNavigationGroup(): ?string
    {
        return 'Data Center';
    }

    protected static ?string $navigationLabel = 'Surat Masuk Barang';

    protected static ?string $pluralModelLabel = 'Surat Masuk Barang';

    protected static ?string $modelLabel = 'Surat Masuk Barang';

    protected static ?string $slug = 'surat-masuk-barang';

    public static function form(Schema $schema): Schema
    {
        return GoodsInForm::configure($schema);
    }

    public static function table(Table $table): Table
    {
        return GoodsInsTable::configure($table);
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
            'index' => ListGoodsIns::route('/'),
            'create' => CreateGoodsIn::route('/create'),
            'edit' => EditGoodsIn::route('/{record}/edit'),
        ];
    }
}
