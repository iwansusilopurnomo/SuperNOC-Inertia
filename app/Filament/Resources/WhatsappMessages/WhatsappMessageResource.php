<?php

namespace App\Filament\Resources\WhatsappMessages;

use App\Filament\Resources\WhatsappMessages\Pages\ListWhatsappMessages;
use App\Filament\Resources\WhatsappMessages\Tables\WhatsappMessagesTable;
use App\Models\WhatsappMessage;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Tables\Table;

class WhatsappMessageResource extends Resource
{
    protected static ?string $model = WhatsappMessage::class;

    protected static string|BackedEnum|null $navigationIcon = 'heroicon-o-chat-bubble-left-right';

    // public static function getNavigationGroup(): ?string
    // {
    //     return 'Client Management';
    // }

    protected static ?int $navigationSort = 1;

    protected static ?string $navigationLabel = 'WhatsApp Messages';

    protected static ?string $pluralModelLabel = 'WhatsApp Messages';

    protected static ?string $modelLabel = 'WhatsApp Message';

    protected static ?string $slug = 'whatsapp-messages';

    public static function table(Table $table): Table
    {
        return WhatsappMessagesTable::configure($table);
    }

    public static function getPages(): array
    {
        return [
            'index' => ListWhatsappMessages::route('/'),
        ];
    }
}
