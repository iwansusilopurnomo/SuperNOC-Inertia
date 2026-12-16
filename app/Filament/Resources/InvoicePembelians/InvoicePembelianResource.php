<?php

namespace App\Filament\Resources\InvoicePembelians;

use App\Filament\Resources\InvoicePembelians\Pages\CreateInvoicePembelian;
use App\Filament\Resources\InvoicePembelians\Pages\EditInvoicePembelian;
use App\Filament\Resources\InvoicePembelians\Pages\ListInvoicePembelians;
use App\Filament\Resources\InvoicePembelians\Schemas\InvoicePembelianForm;
use App\Filament\Resources\InvoicePembelians\Tables\InvoicePembeliansTable;
use App\Models\InvoicePembelian;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;

class InvoicePembelianResource extends Resource
{
    protected static ?string $model = InvoicePembelian::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedShoppingBag;

    public static function getNavigationGroup(): ?string
    {
        return 'Request List';
    }

    protected static ?string $navigationLabel = 'Invoice Penjualan';

    protected static ?string $pluralModelLabel = 'Invoice Penjualan';

    protected static ?string $modelLabel = 'Invoice Penjualan';

    protected static ?string $slug = 'invoice-penjualan';

    public static function form(Schema $schema): Schema
    {
        return InvoicePembelianForm::configure($schema);
    }

    public static function table(Table $table): Table
    {
        return InvoicePembeliansTable::configure($table);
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
            'index' => ListInvoicePembelians::route('/'),
            'create' => CreateInvoicePembelian::route('/create'),
            'edit' => EditInvoicePembelian::route('/{record}/edit'),
        ];
    }
}
