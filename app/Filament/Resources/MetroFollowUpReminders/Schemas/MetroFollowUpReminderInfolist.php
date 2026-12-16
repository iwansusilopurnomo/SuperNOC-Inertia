<?php

namespace App\Filament\Resources\MetroFollowUpReminders\Schemas;

use App\Models\MetroFollowUpReminder;
use Filament\Infolists\Components\TextEntry;
use Filament\Schemas\Components\Grid;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;

class MetroFollowUpReminderInfolist
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make('Status & Progress Follow Up')
                    ->description('Menampilkan status tiket dan apakah sudah dilakukan follow up pada interval 30 menit saat ini.')
                    ->icon('heroicon-o-chart-bar')
                    ->schema([
                        Grid::make(4)
                            ->schema([
                                TextEntry::make('status')
                                    ->label('Status Tiket')
                                    ->badge()
                                    ->formatStateUsing(fn (string $state): string => strtoupper($state))
                                    ->color(fn (string $state): string => match (strtolower($state)) {
                                        'open'   => 'danger',
                                        'closed' => 'success',
                                        default  => 'gray',
                                    }),

                                TextEntry::make('is_followed_up')
                                    ->label('Progress Follow Up Saat Ini')
                                    ->badge()
                                    ->formatStateUsing(function (MetroFollowUpReminder $record): string {
                                        if ($record->isClosed()) {
                                            return 'Selesai (Closed)';
                                        }
                                        return $record->is_followed_up ? '✅ SUDAH DI-FU' : '⚠️ BELUM DI-FU';
                                    })
                                    ->color(function (MetroFollowUpReminder $record): string {
                                        if ($record->isClosed()) {
                                            return 'gray';
                                        }
                                        return $record->is_followed_up ? 'success' : 'warning';
                                    }),

                                TextEntry::make('duration_string')
                                    ->label('Total Durasi Gangguan')
                                    ->badge()
                                    ->color('primary'),

                                TextEntry::make('next_reminder_at')
                                    ->label('Jadwal WA Berikutnya')
                                    ->formatStateUsing(function (MetroFollowUpReminder $record): string {
                                        if ($record->isClosed()) {
                                            return 'Nonaktif (Closed)';
                                        }
                                        return $record->next_reminder_at ? $record->next_reminder_at->format('H:i') : '-';
                                    }),
                            ]),

                        Grid::make(3)
                            ->schema([
                                TextEntry::make('last_follow_up_at')
                                    ->label('Waktu Terakhir Follow Up')
                                    ->dateTime('d/m/Y H:i:s')
                                    ->placeholder('Belum pernah difollow up'),

                                TextEntry::make('last_follow_up_by')
                                    ->label('PIC Terakhir Follow Up')
                                    ->placeholder('-'),

                                TextEntry::make('notification_count')
                                    ->label('Total Reminder Terkirim')
                                    ->suffix(' Kali (Tiap 30 Menit)'),
                            ]),

                        TextEntry::make('last_follow_up_note')
                            ->label('Catatan Perkembangan Terakhir')
                            ->placeholder('Belum ada catatan update')
                            ->columnSpanFull(),
                    ])
                    ->columnSpanFull(),

                Section::make('Informasi Gangguan Metro')
                    ->icon('heroicon-o-signal')
                    ->schema([
                        Grid::make(3)
                            ->schema([
                                TextEntry::make('nama_pelanggan')
                                    ->label('Nama Pelanggan')
                                    ->weight('bold'),

                                TextEntry::make('nama_metro')
                                    ->label('Vendor Metro')
                                    ->badge()
                                    ->color('info'),

                                TextEntry::make('id_metro')
                                    ->label('ID Metro')
                                    ->fontFamily('mono')
                                    ->placeholder('-')
                                    ->copyable(),
                            ]),

                        Grid::make(3)
                            ->schema([
                                TextEntry::make('nomor_tiket')
                                    ->label('Nomor Tiket')
                                    ->fontFamily('mono')
                                    ->placeholder('-')
                                    ->copyable(),

                                TextEntry::make('site_metro')
                                    ->label('Site / Lokasi Metro')
                                    ->placeholder('-'),

                                TextEntry::make('started_at')
                                    ->label('Waktu Mulai Gangguan')
                                    ->dateTime('d/m/Y H:i:s'),
                            ]),

                        TextEntry::make('deskripsi_kendala')
                            ->label('Deskripsi Kendala')
                            ->placeholder('-')
                            ->columnSpanFull(),

                        TextEntry::make('activity_log_id')
                            ->label('Tiket Activity Log Terkait')
                            ->formatStateUsing(function ($state, MetroFollowUpReminder $record) {
                                if (! $record->activityLog) {
                                    return 'Belum ditautkan';
                                }
                                return "#{$record->activityLog->id} &bull; {$record->activityLog->nama_pelanggan} ({$record->activityLog->nama_metro}) — Status: {$record->activityLog->status_report}";
                            })
                            ->badge()
                            ->color(fn (MetroFollowUpReminder $record) => $record->activityLog && strtolower($record->activityLog->status_report) === 'closed' ? 'success' : 'danger')
                            ->url(fn (MetroFollowUpReminder $record) => $record->activity_log_id
                                ? \App\Filament\Resources\ActivityLogs\ActivityLogsResource::getUrl('edit', ['record' => $record->activity_log_id])
                                : null
                            )
                            ->columnSpanFull(),
                    ])
                    ->columnSpanFull(),

                Section::make('Pengaturan Reminder WhatsApp (GoWA)')
                    ->icon('heroicon-o-chat-bubble-left-right')
                    ->schema([
                        Grid::make(3)
                            ->schema([
                                TextEntry::make('interval_minutes')
                                    ->label('Interval Notifikasi')
                                    ->suffix(' Menit Sekali'),

                                TextEntry::make('last_notified_at')
                                    ->label('Terakhir Terkirim WhatsApp')
                                    ->dateTime('d/m/Y H:i:s')
                                    ->placeholder('Belum pernah dikirim'),

                                TextEntry::make('created_at')
                                    ->label('Dibuat Pada')
                                    ->dateTime('d/m/Y H:i:s'),
                            ]),

                        TextEntry::make('wa_recipients')
                            ->label('Nomor WhatsApp Penerima Notifikasi Otomatis')
                            ->columnSpanFull(),
                    ])
                    ->columnSpanFull(),

                Section::make('Catatan Penutupan & Penyelesaian (Closed)')
                    ->icon('heroicon-o-check-badge')
                    ->visible(fn (MetroFollowUpReminder $record) => $record->isClosed())
                    ->schema([
                        Grid::make(2)
                            ->schema([
                                TextEntry::make('closed_at')
                                    ->label('Waktu Ditutup')
                                    ->dateTime('d/m/Y H:i:s'),

                                TextEntry::make('closed_by')
                                    ->label('Ditutup Oleh'),
                            ]),

                        TextEntry::make('closing_notes')
                            ->label('Catatan RFO / Solusi Akhir')
                            ->placeholder('Tidak ada catatan')
                            ->columnSpanFull(),
                    ])
                    ->columnSpanFull(),
            ]);
    }
}

