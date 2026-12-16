<?php

namespace App\Filament\Resources\ActivityLogs;

use App\Filament\Resources\ActivityLogs\Pages\CreateActivityLogs;
use App\Filament\Resources\ActivityLogs\Pages\EditActivityLogs;
use App\Filament\Resources\ActivityLogs\Pages\ListActivityLogs;
use App\Filament\Resources\ActivityLogs\Schemas\ActivityLogsForm;
use App\Filament\Resources\ActivityLogs\Tables\ActivityLogsTable;
use App\Models\ActivityLogs;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;

class ActivityLogsResource extends Resource
{
    protected static ?string $model = ActivityLogs::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedPencilSquare;

    public static function getNavigationGroup(): ?string
    {
        return 'Client Management';
    }

    protected static ?int $navigationSort = 2;

    protected static ?string $navigationLabel = 'Reseller Logs';

    protected static ?string $pluralModelLabel = 'Activity Logs';

    protected static ?string $modelLabel = 'Activity Log';

    protected static ?string $slug = 'activity-logs';

    public static function form(Schema $schema): Schema
    {
        return ActivityLogsForm::configure($schema);
    }

    public static function table(Table $table): Table
    {
        return ActivityLogsTable::configure($table);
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
            'index' => ListActivityLogs::route('/'),
            'create' => CreateActivityLogs::route('/create'),
            'edit' => EditActivityLogs::route('/{record}/edit'),
        ];
    }
}
