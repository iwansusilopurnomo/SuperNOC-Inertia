<?php

namespace App\Filament\Resources\OrderBarangs\Pages;

use App\Filament\Resources\OrderBarangs\OrderBarangResource;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\CreateRecord;

class CreateOrderBarang extends CreateRecord
{
    protected static string $resource = OrderBarangResource::class;

    protected static ?string $title = 'Buat Permintaan / Order Barang';

    protected function getRedirectUrl(): string
    {
        // Arahkan ke halaman preview PDF resmi (HTML yang memuat PDF viewer tanpa bentrok SPA Livewire)
        return route('order-barang.preview', $this->record);
    }

    protected function afterCreate(): void
    {
        $this->record->initializeApprovals();
        $this->record->sendApprovalWhatsAppNotifications();
    }

    protected function getCreatedNotification(): ?Notification
    {
        return Notification::make()
            ->success()
            ->title('Permintaan Barang Berhasil Disimpan')
            ->body('Notifikasi approval telah dikirimkan ke WhatsApp PIC terkait.');
    }
}

