<?php

namespace App\Filament\Resources\DataInterkoneksis;

use App\Filament\Resources\DataInterkoneksis\Pages\CreateDataInterkoneksi;
use App\Filament\Resources\DataInterkoneksis\Pages\EditDataInterkoneksi;
use App\Filament\Resources\DataInterkoneksis\Pages\ListDataInterkoneksis;
use App\Filament\Resources\DataInterkoneksis\Schemas\DataInterkoneksiForm;
use App\Filament\Resources\DataInterkoneksis\Tables\DataInterkoneksiTable;
use App\Models\DataInterkoneksi;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;

class DataInterkoneksiResource extends Resource
{
    protected static ?string $model = DataInterkoneksi::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedArrowsRightLeft;

    public static function getNavigationGroup(): ?string
    {
        return 'Data Center';
    }

    protected static ?int $navigationSort = 6;

    protected static ?string $navigationLabel = 'Interkoneksi';

    protected static ?string $pluralModelLabel = 'Data Interkoneksi';

    protected static ?string $modelLabel = 'Interkoneksi';

    protected static ?string $slug = 'data-interkoneksi';

    public static function form(Schema $schema): Schema
    {
        return DataInterkoneksiForm::configure($schema);
    }

    public static function table(Table $table): Table
    {
        return DataInterkoneksiTable::configure($table);
    }

    public static function getRelations(): array
    {
        return [];
    }

    public static function getPages(): array
    {
        return [
            'index' => ListDataInterkoneksis::route('/'),
            'create' => CreateDataInterkoneksi::route('/create'),
            'edit' => EditDataInterkoneksi::route('/{record}/edit'),
        ];
    }
}
