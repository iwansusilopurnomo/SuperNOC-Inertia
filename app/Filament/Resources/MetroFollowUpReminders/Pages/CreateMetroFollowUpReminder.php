<?php

namespace App\Filament\Resources\MetroFollowUpReminders\Pages;

use App\Filament\Resources\MetroFollowUpReminders\MetroFollowUpReminderResource;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\CreateRecord;

class CreateMetroFollowUpReminder extends CreateRecord
{
    protected static string $resource = MetroFollowUpReminderResource::class;

    protected function mutateFormDataBeforeCreate(array $data): array
    {
        $data['created_by'] = auth()->user()?->name ?: 'NOC';

        return $data;
    }

    protected function afterCreate(): void
    {
        $sendImmediate = $this->data['send_immediate_notification'] ?? true;

        if ($sendImmediate && $this->record->isOpen()) {
            $sent = $this->record->sendWhatsAppNotification();

            if ($sent) {
                Notification::make()
                    ->title('Pengingat WA Terkirim')
                    ->body('Pesan WhatsApp pertama berhasil dikirimkan ke nomor penerima.')
                    ->success()
                    ->send();
            } else {
                Notification::make()
                    ->title('Gagal Mengirim WA')
                    ->body('Tiket tersimpan, namun terjadi kendala saat mengirim pesan WhatsApp.')
                    ->warning()
                    ->send();
            }
        }
    }

    protected function getRedirectUrl(): string
    {
        return $this->getResource()::getUrl('view', ['record' => $this->record]);
    }
}

