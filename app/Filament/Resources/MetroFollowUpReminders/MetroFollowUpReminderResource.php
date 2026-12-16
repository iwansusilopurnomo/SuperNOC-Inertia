<?php

namespace App\Filament\Resources\MetroFollowUpReminders;

use App\Filament\Resources\MetroFollowUpReminders\Pages\CreateMetroFollowUpReminder;
use App\Filament\Resources\MetroFollowUpReminders\Pages\EditMetroFollowUpReminder;
use App\Filament\Resources\MetroFollowUpReminders\Pages\ListMetroFollowUpReminders;
use App\Filament\Resources\MetroFollowUpReminders\Pages\ViewMetroFollowUpReminder;
use App\Filament\Resources\MetroFollowUpReminders\Schemas\MetroFollowUpReminderForm;
use App\Filament\Resources\MetroFollowUpReminders\Schemas\MetroFollowUpReminderInfolist;
use App\Filament\Resources\MetroFollowUpReminders\Tables\MetroFollowUpRemindersTable;
use App\Models\MetroFollowUpReminder;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Tables\Table;

class MetroFollowUpReminderResource extends Resource
{
    protected static ?string $model = MetroFollowUpReminder::class;

    protected static string|BackedEnum|null $navigationIcon = 'heroicon-o-bell-alert';

    public static function getNavigationGroup(): ?string
    {
        return 'Client Management';
    }

    protected static ?int $navigationSort = 9;

    protected static ?string $navigationLabel = 'Reminder FU Metro';

    protected static ?string $pluralModelLabel = 'Reminder Follow Up Metro';

    protected static ?string $modelLabel = 'Reminder Gangguan Metro';

    protected static ?string $slug = 'reminder-follow-up-metro';

    public static function form(Schema $schema): Schema
    {
        return MetroFollowUpReminderForm::configure($schema);
    }

    public static function table(Table $table): Table
    {
        return MetroFollowUpRemindersTable::configure($table);
    }

    public static function infolist(Schema $schema): Schema
    {
        return MetroFollowUpReminderInfolist::configure($schema);
    }

    public static function getRelations(): array
    {
        return [];
    }

    public static function getPages(): array
    {
        return [
            'index'  => ListMetroFollowUpReminders::route('/'),
            'create' => CreateMetroFollowUpReminder::route('/create'),
            'view'   => ViewMetroFollowUpReminder::route('/{record}'),
            'edit'   => EditMetroFollowUpReminder::route('/{record}/edit'),
        ];
    }
}

