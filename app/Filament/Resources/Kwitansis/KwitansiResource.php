<?php

namespace App\Filament\Resources\Kwitansis;

use App\Filament\Resources\Kwitansis\Pages\CreateKwitansi;
use App\Filament\Resources\Kwitansis\Pages\EditKwitansi;
use App\Filament\Resources\Kwitansis\Pages\ListKwitansis;
use App\Filament\Resources\Kwitansis\Schemas\KwitansiForm;
use App\Filament\Resources\Kwitansis\Tables\KwitansisTable;
use App\Models\Kwitansi;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;

class KwitansiResource extends Resource
{
    protected static ?string $model = Kwitansi::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedReceiptPercent;

    public static function getNavigationGroup(): ?string
    {
        return 'Request List';
    }

    protected static ?string $navigationLabel = 'Kwitansi';

    protected static ?string $pluralModelLabel = 'Kwitansi';

    protected static ?string $modelLabel = 'Kwitansi';

    protected static ?string $slug = 'kwitansi';

    protected static ?int $navigationSort = 3;

    public static function form(Schema $schema): Schema
    {
        return KwitansiForm::configure($schema);
    }

    public static function table(Table $table): Table
    {
        return KwitansisTable::configure($table);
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
            'index' => ListKwitansis::route('/'),
            'create' => CreateKwitansi::route('/create'),
            'edit' => EditKwitansi::route('/{record}/edit'),
        ];
    }
}
