<?php

namespace App\Filament\Resources\DataOTBS;

use App\Filament\Resources\DataOTBS\Pages\CreateDataOTB;
use App\Filament\Resources\DataOTBS\Pages\EditDataOTB;
use App\Filament\Resources\DataOTBS\Pages\ListDataOTBS;
use App\Filament\Resources\DataOTBS\Schemas\DataOTBForm;
use App\Filament\Resources\DataOTBS\Tables\DataOTBSTable;
use App\Models\DataOTB;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;

class DataOTBResource extends Resource
{
    protected static ?string $model = DataOTB::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedServerStack;

    public static function getNavigationGroup(): ?string
    {
        return 'Data Center';
    }

    protected static ?int $navigationSort = 5;

    protected static ?string $navigationLabel = 'Data OTB';

    protected static ?string $pluralModelLabel = 'Daftar OTB';

    protected static ?string $modelLabel = 'OTB';

    protected static ?string $slug = 'data-otb';

    public static function form(Schema $schema): Schema
    {
        return DataOTBForm::configure($schema);
    }

    public static function table(Table $table): Table
    {
        return DataOTBSTable::configure($table);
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
            'index' => ListDataOTBS::route('/'),
            'create' => CreateDataOTB::route('/create'),
            'edit' => EditDataOTB::route('/{record}/edit'),
        ];
    }
}
