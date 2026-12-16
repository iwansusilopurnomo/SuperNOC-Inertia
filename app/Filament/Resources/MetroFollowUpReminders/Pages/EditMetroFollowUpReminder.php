<?php

namespace App\Filament\Resources\MetroFollowUpReminders\Pages;

use App\Filament\Resources\MetroFollowUpReminders\MetroFollowUpReminderResource;
use Filament\Actions\DeleteAction;
use Filament\Actions\ViewAction;
use Filament\Resources\Pages\EditRecord;

class EditMetroFollowUpReminder extends EditRecord
{
    protected static string $resource = MetroFollowUpReminderResource::class;

    protected function getHeaderActions(): array
    {
        return [
            ViewAction::make(),
            DeleteAction::make(),
        ];
    }

    protected function getRedirectUrl(): string
    {
        return $this->getResource()::getUrl('view', ['record' => $this->record]);
    }
}

