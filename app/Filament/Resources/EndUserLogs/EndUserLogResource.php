<?php

namespace App\Filament\Resources\EndUserLogs;

use App\Filament\Resources\EndUserLogs\Pages\CreateEndUserLog;
use App\Filament\Resources\EndUserLogs\Pages\EditEndUserLog;
use App\Filament\Resources\EndUserLogs\Pages\ListEndUserLogs;
use App\Filament\Resources\EndUserLogs\Schemas\EndUserLogForm;
use App\Filament\Resources\EndUserLogs\Tables\EndUserLogsTable;
use App\Models\EndUserLog;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;

class EndUserLogResource extends Resource
{
    protected static ?string $model = EndUserLog::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedUsers;

    public static function getNavigationGroup(): ?string
    {
        return 'Client Management';
    }

    protected static ?int $navigationSort = 4;

    protected static ?string $navigationLabel = 'End User Logs';

    protected static ?string $pluralModelLabel = 'End User Logs';

    protected static ?string $modelLabel = 'End User Log';

    protected static ?string $slug = 'end-user-logs';

    public static function form(Schema $schema): Schema
    {
        return EndUserLogForm::configure($schema);
    }

    public static function table(Table $table): Table
    {
        return EndUserLogsTable::configure($table);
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
            'index' => ListEndUserLogs::route('/'),
            'create' => CreateEndUserLog::route('/create'),
            'edit' => EditEndUserLog::route('/{record}/edit'),
        ];
    }
}
