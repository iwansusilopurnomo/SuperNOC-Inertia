<?php

namespace App\Filament\Resources\OrderBarangs;

use App\Filament\Resources\OrderBarangs\Pages\CreateOrderBarang;
use App\Filament\Resources\OrderBarangs\Pages\EditOrderBarang;
use App\Filament\Resources\OrderBarangs\Pages\ListOrderBarangs;
use App\Filament\Resources\OrderBarangs\Schemas\OrderBarangForm;
use App\Filament\Resources\OrderBarangs\Tables\OrderBarangsTable;
use App\Models\OrderBarang;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;

class OrderBarangResource extends Resource
{
    protected static ?string $model = OrderBarang::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedClipboardDocumentList;

    public static function getNavigationGroup(): ?string
    {
        return 'Request List';
    }

    protected static ?string $navigationLabel = 'Permintaan Barang';

    protected static ?string $slug = 'order-barang';

    public static function form(Schema $schema): Schema
    {
        return OrderBarangForm::configure($schema);
    }

    public static function table(Table $table): Table
    {
        return OrderBarangsTable::configure($table);
    }

    public static function getPages(): array
    {
        return [
            'index' => ListOrderBarangs::route('/'),
            'create' => CreateOrderBarang::route('/create'),
            'edit' => EditOrderBarang::route('/{record}/edit'),
        ];
    }
}

