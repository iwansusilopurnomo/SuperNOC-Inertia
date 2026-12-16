<?php

namespace App\Filament\Resources\MetroFollowUpReminders\Pages;

use App\Filament\Resources\MetroFollowUpReminders\MetroFollowUpReminderResource;
use Filament\Actions\Action;
use Filament\Actions\CreateAction;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\ListRecords;
use Illuminate\Support\Facades\Artisan;

class ListMetroFollowUpReminders extends ListRecords
{
    protected static string $resource = MetroFollowUpReminderResource::class;

    protected function getHeaderActions(): array
    {
        return [
            //
        ];
    }
}

