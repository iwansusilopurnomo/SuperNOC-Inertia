<?php

namespace App\Filament\Resources\MetroFollowUpReminders\Tables;

use App\Models\ActivityLogs;
use App\Models\MetroFollowUpReminder;
use Filament\Actions\Action;
use Filament\Actions\ActionGroup;
use Filament\Actions\CreateAction;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Actions\ViewAction;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Notifications\Notification;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Support\Facades\Artisan;

class MetroFollowUpRemindersTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->heading('Reminder Follow Up Metro')
            ->description('Monitoring gangguan sirkuit metro dan pengiriman reminder WhatsApp berkala setiap 30 menit ke pelanggan & vendor.')
            ->headerActions([
                CreateAction::make()
                    ->label('Tambah Gangguan')
                    ->icon('heroicon-o-plus')
                    ->color('primary'),

                Action::make('periksa_reminders')
                    ->label('Periksa Jadwal WA')
                    ->icon('heroicon-o-arrow-path')
                    ->color('warning')
                    ->requiresConfirmation()
                    ->modalHeading('Periksa & Kirim Pengingat WhatsApp?')
                    ->modalDescription('Sistem akan memeriksa semua tiket gangguan aktif dan mengirimkan pesan WhatsApp jika interval 30 menit telah tercapai.')
                    ->modalSubmitActionLabel('Periksa Sekarang')
                    ->action(function () {
                        Artisan::call('metro:send-reminders');

                        Notification::make()
                            ->title('Pemeriksaan Jadwal Selesai')
                            ->body('Sistem telah memeriksa antrean reminder WhatsApp sesuai jadwal 30 menit.')
                            ->success()
                            ->send();
                    }),
            ])
            ->columns([
                TextColumn::make('status')
                    ->label('Status')
                    ->badge()
                    ->formatStateUsing(fn (string $state): string => strtoupper($state))
                    ->color(fn (string $state): string => match (strtolower($state)) {
                        'open'   => 'danger',
                        'closed' => 'success',
                        default  => 'gray',
                    })
                    ->sortable(),

                TextColumn::make('is_followed_up')
                    ->label('Progress FU (30m)')
                    ->badge()
                    ->formatStateUsing(function (MetroFollowUpReminder $record): string {
                        if ($record->isClosed()) {
                            return 'Normal / Closed';
                        }
                        return $record->is_followed_up ? 'Sudah di-FU' : 'Belum di-FU';
                    })
                    ->color(function (MetroFollowUpReminder $record): string {
                        if ($record->isClosed()) {
                            return 'gray';
                        }
                        return $record->is_followed_up ? 'success' : 'warning';
                    })
                    ->icon(function (MetroFollowUpReminder $record): ?string {
                        if ($record->isClosed()) {
                            return 'heroicon-m-check';
                        }
                        return $record->is_followed_up ? 'heroicon-m-check-badge' : 'heroicon-m-exclamation-triangle';
                    })
                    ->sortable(),

                TextColumn::make('nama_pelanggan')
                    ->label('Pelanggan')
                    ->searchable()
                    ->sortable()
                    ->wrap(),

                TextColumn::make('nama_metro')
                    ->label('Vendor Metro')
                    ->badge()
                    ->color('primary')
                    ->searchable()
                    ->sortable(),

                TextColumn::make('nomor_tiket')
                    ->label('No. Tiket')
                    ->fontFamily('mono')
                    ->placeholder('-')
                    ->searchable()
                    ->toggleable(isToggledHiddenByDefault: true),

                TextColumn::make('started_at')
                    ->label('Mulai Gangguan')
                    ->dateTime('d/m/Y H:i')
                    ->sortable(),

                TextColumn::make('duration_string')
                    ->label('Durasi')
                    ->badge()
                    ->color('gray')
                    ->toggleable(),

                TextColumn::make('notification_count')
                    ->label('Notif Terkirim')
                    ->suffix('x')
                    ->alignCenter()
                    ->sortable(),

                TextColumn::make('last_follow_up_at')
                    ->label('FU Terakhir')
                    ->dateTime('d/m/Y H:i')
                    ->placeholder('Belum ada')
                    ->toggleable(isToggledHiddenByDefault: true),

                TextColumn::make('next_reminder_at')
                    ->label('Next WA')
                    ->time('H:i')
                    ->placeholder('-')
                    ->description(fn (MetroFollowUpReminder $record) => $record->isOpen() ? 'Tiap 30 Menit' : 'Nonaktif')
                    ->toggleable(),
            ])
            ->defaultSort('created_at', 'desc')
            ->filters([
                SelectFilter::make('status')
                    ->label('Status Tiket')
                    ->options([
                        'open'   => 'Open (Aktif)',
                        'closed' => 'Closed (Selesai)',
                    ]),

                SelectFilter::make('is_followed_up')
                    ->label('Status Progress FU')
                    ->options([
                        '1' => 'Sudah di-Follow Up',
                        '0' => 'Belum di-Follow Up',
                    ]),

                SelectFilter::make('nama_metro')
                    ->label('Vendor Metro')
                    ->options(function () {
                        $fromDb = \App\Models\DaftarMetro::query()
                            ->whereNotNull('nama_metro')
                            ->where('nama_metro', '!=', '')
                            ->distinct()
                            ->pluck('nama_metro')
                            ->map(fn ($item) => \App\Models\DaftarMetro::normalizeNamaMetro(trim((string) $item)))
                            ->filter()
                            ->unique()
                            ->sort()
                            ->values()
                            ->toArray();

                        $knownPT = array_keys(\App\Models\DaftarMetro::getKnownMetros());
                        $all = collect($fromDb)->merge($knownPT)->filter()->unique()->sort()->values();
                        $options = $all->combine($all)->toArray();

                        $existing = MetroFollowUpReminder::query()
                            ->whereNotNull('nama_metro')
                            ->where('nama_metro', '!=', '')
                            ->distinct()
                            ->pluck('nama_metro', 'nama_metro')
                            ->toArray();

                        return array_merge($options, $existing);
                    }),
            ])
            ->recordActions([
                ViewAction::make()
                    ->label('Periksa')
                    ->icon('heroicon-o-eye')
                    ->color('info'),

                Action::make('mark_followed_up')
                    ->label('Tandai Sudah FU')
                    ->icon('heroicon-o-check-circle')
                    ->color('success')
                    ->visible(fn (MetroFollowUpReminder $record) => $record->isOpen())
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
                            ->placeholder('Contoh: Koordinasi dengan PIC vendor, teknisi sedang perbaikan splicing kabel optik di lokasi...')
                            ->required()
                            ->rows(3),
                    ])
                    ->action(function (MetroFollowUpReminder $record, array $data) {
                        $record->recordFollowUp($data['note'], $data['user_name']);

                        Notification::make()
                            ->title('Status Diperbarui')
                            ->body("Gangguan pelanggan '{$record->nama_pelanggan}' berhasil ditandai SUDAH DI-FU.")
                            ->success()
                            ->send();
                    }),

                Action::make('close_gangguan')
                    ->label('Close Gangguan')
                    ->icon('heroicon-o-x-circle')
                    ->color('danger')
                    ->visible(fn (MetroFollowUpReminder $record) => $record->isOpen())
                    ->requiresConfirmation()
                    ->modalHeading('Close Gangguan & Hentikan Notifikasi WhatsApp')
                    ->modalDescription('Apakah Anda yakin gangguan ini sudah selesai? Notifikasi reminder WhatsApp setiap 30 menit akan otomatis DIHENTIKAN.')
                    ->modalSubmitActionLabel('Ya, Close Gangguan')
                    ->form([
                        TextInput::make('user_name')
                            ->label('Nama PIC / Penutup Tiket')
                            ->default(fn () => auth()->user()?->name ?: 'NOC')
                            ->required(),
                        Textarea::make('closing_notes')
                            ->label('Catatan RFO / Solusi Penyelesaian')
                            ->placeholder('Contoh: Link UP normal setelah teknisi vendor memperbaiki konektor SFP di OTB.')
                            ->rows(3),
                    ])
                    ->action(function (MetroFollowUpReminder $record, array $data) {
                        $record->closeGangguan($data['closing_notes'] ?? null, $data['user_name']);

                        Notification::make()
                            ->title('Gangguan Ditutup (Closed)')
                            ->body("Tiket pelanggan '{$record->nama_pelanggan}' telah ditutup. Notifikasi WhatsApp 30 menit dihentikan.")
                            ->success()
                            ->send();
                    }),

                ActionGroup::make([
                    Action::make('send_wa_now')
                        ->label('Kirim Notifikasi WA Sekarang')
                        ->icon('heroicon-o-chat-bubble-left-ellipsis')
                        ->color('info')
                        ->visible(fn (MetroFollowUpReminder $record) => $record->isOpen())
                        ->requiresConfirmation()
                        ->modalHeading('Kirim Pesan WhatsApp Manual')
                        ->modalDescription('Pesan reminder berisi link update dan tombol close akan langsung dikirim ke WhatsApp.')
                        ->action(function (MetroFollowUpReminder $record) {
                            $sent = $record->sendWhatsAppNotification();
                            if ($sent) {
                                Notification::make()
                                    ->title('Notifikasi Berhasil Dikirim')
                                    ->body('Pesan WhatsApp telah dikirimkan ke nomor penerima.')
                                    ->success()
                                    ->send();
                            } else {
                                Notification::make()
                                    ->title('Pengiriman Gagal')
                                    ->body('Periksa log sistem dan konfigurasi GoWA.')
                                    ->danger()
                                    ->send();
                            }
                        }),

                    Action::make('open_public_url')
                        ->label('Buka Link Publik WhatsApp')
                        ->icon('heroicon-o-arrow-top-right-on-square')
                        ->url(fn (MetroFollowUpReminder $record) => $record->getSignedViewUrl())
                        ->openUrlInNewTab(),

                    EditAction::make(),
                    DeleteAction::make(),
                ]),
            ]);
    }
}

