<?php

namespace App\Filament\Resources\Emails\Pages;

use App\Filament\Resources\Emails\EmailResource;
use Filament\Actions\Action;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\ViewRecord;
use Illuminate\Support\Facades\Mail;

class ViewEmail extends ViewRecord
{
    protected static string $resource = EmailResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Action::make('sendEmail')
                ->label('Kirim Email')
                ->icon('heroicon-o-paper-airplane')
                ->color('success')
                ->requiresConfirmation()
                ->modalHeading('Kirim Email Sekarang?')
                ->modalDescription(fn () => "Email akan dikirimkan ke {$this->record->email_penerima} dengan subjek: \"{$this->record->judul_email}\".")
                ->action(function () {
                    $record = $this->record;

                    try {
                        Mail::send([], [], function ($message) use ($record) {
                            $senderName = auth()->user()?->name ?? config('mail.from.name', 'Iwan Susilo Purnomo');
                            $senderEmail = config('mail.from.address', 'iwan.susilo@gmdp.net.id');

                            $message->from($senderEmail, $senderName)
                                ->to($record->email_penerima)
                                ->subject($record->judul_email);

                            if (! empty($record->cc_email) && is_array($record->cc_email)) {
                                $validCcs = array_filter($record->cc_email);
                                if (! empty($validCcs)) {
                                    $message->cc($validCcs);
                                }
                            }

                            $htmlBody = $record->deskripsi_email ?: '<p>(Tanpa isi pesan)</p>';
                            $message->html($htmlBody);
                        });

                        $record->update([
                            'status' => 'sent',
                            'sent_at' => now(),
                        ]);

                        Notification::make()
                            ->title('Email Berhasil Dikirim')
                            ->body("Email ke {$record->email_penerima} berhasil diproses.")
                            ->success()
                            ->send();
                    } catch (\Throwable $e) {
                        Notification::make()
                            ->title('Gagal Mengirim Email')
                            ->body($e->getMessage())
                            ->danger()
                            ->send();
                    }
                }),
            EditAction::make(),
            DeleteAction::make(),
        ];
    }
}

