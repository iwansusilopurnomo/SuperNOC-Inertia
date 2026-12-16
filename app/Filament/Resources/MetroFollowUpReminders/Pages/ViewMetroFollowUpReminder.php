<?php

namespace App\Filament\Resources\MetroFollowUpReminders\Pages;

use App\Filament\Resources\MetroFollowUpReminders\MetroFollowUpReminderResource;
use Filament\Actions\Action;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\ViewRecord;

class ViewMetroFollowUpReminder extends ViewRecord
{
    protected static string $resource = MetroFollowUpReminderResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Action::make('mark_followed_up')
                ->label('Tandai Sudah Follow Up')
                ->icon('heroicon-o-check-circle')
                ->color('success')
                ->visible(fn () => $this->record->isOpen())
                ->modalHeading('Update Progress Follow Up')
                ->modalDescription('Catat perkembangan terkini dan tandai bahwa tim sudah melakukan follow up pada interval 30 menit ini.')
                ->modalSubmitActionLabel('Simpan & Tandai FU')
                ->form([
                    TextInput::make('user_name')
                        ->label('Nama PIC / NOC')
                        ->default(fn () => auth()->user()?->name ?: 'NOC')
                        ->required(),
                    Textarea::make('note')
                        ->label('Catatan Perkembangan / Estimasi Terkini')
                        ->placeholder('Contoh: Koordinasi dengan PIC vendor, teknisi sedang proses splicing kabel optik di lokasi...')
                        ->required()
                        ->rows(3),
                ])
                ->action(function (array $data) {
                    $this->record->recordFollowUp($data['note'], $data['user_name']);

                    Notification::make()
                        ->title('Progress Diperbarui')
                        ->body("Gangguan pelanggan '{$this->record->nama_pelanggan}' berhasil ditandai SUDAH DI-FU.")
                        ->success()
                        ->send();
                }),

            Action::make('close_gangguan')
                ->label('Close Gangguan')
                ->icon('heroicon-o-x-circle')
                ->color('danger')
                ->visible(fn () => $this->record->isOpen())
                ->requiresConfirmation()
                ->modalHeading('Close Gangguan & Hentikan Notifikasi WhatsApp')
                ->modalDescription('Apakah Anda yakin gangguan ini sudah selesai? Notifikasi reminder WhatsApp setiap 30 menit akan otomatis DIHENTIKAN.')
                ->modalSubmitActionLabel('Ya, Tutup Gangguan & Hentikan Notif')
                ->form([
                    TextInput::make('user_name')
                        ->label('Nama PIC / Penutup Tiket')
                        ->default(fn () => auth()->user()?->name ?: 'NOC')
                        ->required(),
                    Textarea::make('closing_notes')
                        ->label('Catatan RFO / Solusi Penyelesaian')
                        ->placeholder('Contoh: Link UP normal setelah teknisi vendor menyelesaikan perbaikan splicing core optik.')
                        ->rows(3),
                ])
                ->action(function (array $data) {
                    $this->record->closeGangguan($data['closing_notes'] ?? null, $data['user_name']);

                    Notification::make()
                        ->title('Gangguan Ditutup (Closed)')
                        ->body("Tiket gangguan pelanggan '{$this->record->nama_pelanggan}' resmi ditutup. Notifikasi reminder WhatsApp setiap 30 menit telah DIHENTIKAN.")
                        ->success()
                        ->send();
                }),

            Action::make('send_wa_now')
                ->label('Kirim Notifikasi WA Sekarang')
                ->icon('heroicon-o-chat-bubble-left-ellipsis')
                ->color('info')
                ->visible(fn () => $this->record->isOpen())
                ->requiresConfirmation()
                ->modalHeading('Kirim Pengingat WhatsApp Manual')
                ->modalDescription('Pesan reminder berisi link update FU dan tombol close akan langsung dikirimkan ke nomor WhatsApp terdaftar.')
                ->action(function () {
                    $sent = $this->record->sendWhatsAppNotification();

                    if ($sent) {
                        Notification::make()
                            ->title('Notifikasi Terkirim')
                            ->body('Pesan WhatsApp berhasil dikirimkan ke tim.')
                            ->success()
                            ->send();
                    } else {
                        Notification::make()
                            ->title('Gagal Mengirim')
                            ->body('Terjadi kendala saat mengirim pesan via GoWA.')
                            ->danger()
                            ->send();
                    }
                }),

            Action::make('open_public_view')
                ->label('Buka Link Publik WA')
                ->icon('heroicon-o-arrow-top-right-on-square')
                ->color('gray')
                ->url(fn () => $this->record->getSignedViewUrl())
                ->openUrlInNewTab(),

            EditAction::make(),
            DeleteAction::make(),
        ];
    }
}

