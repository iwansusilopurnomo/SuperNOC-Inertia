<?php

namespace App\Filament\Resources\MetroFollowUpReminders\Schemas;

use App\Models\ActivityLogs;
use App\Models\DaftarMetro;
use Filament\Forms\Components\DateTimePicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Components\Grid;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Components\Utilities\Set;
use Filament\Schemas\Schema;

class MetroFollowUpReminderForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make('Informasi Pelanggan & Metro')
                    ->description('Tentukan data pelanggan dan vendor metro yang sedang mengalami kendala.')
                    ->icon('heroicon-o-signal')
                    ->collapsible()
                    ->schema([
                        Grid::make(3)
                            ->schema([
                                Select::make('nama_metro')
                                    ->label('Nama Vendor Metro')
                                    ->placeholder('Pilih vendor metro...')
                                    ->options(function () {
                                        $fromDb = DaftarMetro::query()
                                            ->whereNotNull('nama_metro')
                                            ->where('nama_metro', '!=', '')
                                            ->distinct()
                                            ->pluck('nama_metro')
                                            ->map(fn ($item) => DaftarMetro::normalizeNamaMetro(trim((string) $item)))
                                            ->filter()
                                            ->unique()
                                            ->sort()
                                            ->values()
                                            ->toArray();

                                        $knownPT = array_keys(DaftarMetro::getKnownMetros());

                                        $all = collect($fromDb)
                                            ->merge($knownPT)
                                            ->filter()
                                            ->unique()
                                            ->sort()
                                            ->values();

                                        return $all->combine($all)->toArray();
                                    })
                                    ->searchable()
                                    ->required()
                                    ->createOptionForm([
                                        TextInput::make('nama_metro')
                                            ->label('Nama Vendor Baru (Nama PT)')
                                            ->placeholder('Contoh: PT Indonesia Comnets Plus')
                                            ->required(),
                                    ])
                                    ->createOptionUsing(fn (array $data): string => DaftarMetro::normalizeNamaMetro(trim($data['nama_metro'])))
                                    ->live(),

                                Select::make('id_metro')
                                    ->label('ID Metro / Circuit ID')
                                    ->placeholder('Cari ID Metro & Pelanggan...')
                                    ->searchable()
                                    ->options(function (Get $get) {
                                        $namaMetro = $get('nama_metro');
                                        $query = DaftarMetro::query();

                                        if (filled($namaMetro)) {
                                            $searchPatterns = [$namaMetro];
                                            $knownMetros = DaftarMetro::getKnownMetros();
                                            if (isset($knownMetros[$namaMetro]['search'])) {
                                                $searchPatterns = array_merge($searchPatterns, $knownMetros[$namaMetro]['search']);
                                            }
                                            if (isset($knownMetros[$namaMetro]['short'])) {
                                                $searchPatterns[] = $knownMetros[$namaMetro]['short'];
                                            }

                                            $matchedQuery = (clone $query)->where(function ($q) use ($searchPatterns, $namaMetro) {
                                                $q->where('nama_metro', 'like', "%{$namaMetro}%");
                                                foreach ($searchPatterns as $pattern) {
                                                    $q->orWhere('nama_metro', 'like', $pattern);
                                                }
                                            });

                                            if ($matchedQuery->exists()) {
                                                $query = $matchedQuery;
                                            }
                                        }

                                        return $query->limit(50)->get()->mapWithKeys(function ($metro) {
                                            $key = filled($metro->id_metro) ? $metro->id_metro : "METRO-{$metro->id}";
                                            $idDisplay = filled($metro->id_metro) ? $metro->id_metro : '-';
                                            $label = "{$idDisplay} — {$metro->nama_pelanggan}" . (filled($metro->nama_metro) ? " ({$metro->nama_metro})" : '');
                                            return [$key => $label];
                                        })->toArray();
                                    })
                                    ->getSearchResultsUsing(function (string $search, Get $get) {
                                        $namaMetro = $get('nama_metro');
                                        $query = DaftarMetro::query()
                                            ->where(function ($q) use ($search) {
                                                $q->where('id_metro', 'like', "%{$search}%")
                                                  ->orWhere('nama_pelanggan', 'like', "%{$search}%")
                                                  ->orWhere('nama_metro', 'like', "%{$search}%");
                                            });

                                        if (filled($namaMetro)) {
                                            $searchPatterns = [$namaMetro];
                                            $knownMetros = DaftarMetro::getKnownMetros();
                                            if (isset($knownMetros[$namaMetro]['search'])) {
                                                $searchPatterns = array_merge($searchPatterns, $knownMetros[$namaMetro]['search']);
                                            }
                                            if (isset($knownMetros[$namaMetro]['short'])) {
                                                $searchPatterns[] = $knownMetros[$namaMetro]['short'];
                                            }

                                            $filtered = (clone $query)->where(function ($q) use ($searchPatterns, $namaMetro) {
                                                $q->where('nama_metro', 'like', "%{$namaMetro}%");
                                                foreach ($searchPatterns as $pattern) {
                                                    $q->orWhere('nama_metro', 'like', $pattern);
                                                }
                                            });

                                            if ($filtered->exists()) {
                                                $query = $filtered;
                                            }
                                        }

                                        return $query->limit(50)->get()->mapWithKeys(function ($metro) {
                                            $key = filled($metro->id_metro) ? $metro->id_metro : "METRO-{$metro->id}";
                                            $idDisplay = filled($metro->id_metro) ? $metro->id_metro : '-';
                                            $label = "{$idDisplay} — {$metro->nama_pelanggan}" . (filled($metro->nama_metro) ? " ({$metro->nama_metro})" : '');
                                            return [$key => $label];
                                        })->toArray();
                                    })
                                    ->live()
                                    ->afterStateUpdated(function ($state, Set $set) {
                                        if (blank($state)) {
                                            return;
                                        }
                                        $found = DaftarMetro::where('id_metro', $state)->first();
                                        if ($found) {
                                            $set('nama_pelanggan', $found->nama_pelanggan);
                                            if (filled($found->nama_metro)) {
                                                $set('nama_metro', DaftarMetro::normalizeNamaMetro($found->nama_metro));
                                            }
                                            if (filled($found->site_metro ?? $found->lokasi ?? null)) {
                                                $set('site_metro', $found->site_metro ?? $found->lokasi);
                                            }
                                        }
                                    }),

                                TextInput::make('nama_pelanggan')
                                    ->label('Nama Pelanggan')
                                    ->placeholder('Contoh: Bank Jateng Cabang Kudus')
                                    ->required(),
                            ]),

                        Grid::make(3)
                            ->schema([
                                TextInput::make('nomor_tiket')
                                    ->label('Nomor Tiket Vendor / Internal')
                                    ->placeholder('Contoh: INC123456 / TKT-2026-11-001'),

                                TextInput::make('site_metro')
                                    ->label('Site / Lokasi Metro')
                                    ->placeholder('Contoh: POP Duren Tiga / Gedung Cyber Lt 5'),

                                DateTimePicker::make('started_at')
                                    ->label('Waktu Mulai Gangguan')
                                    ->default(now())
                                    ->required(),
                            ]),

                        Textarea::make('deskripsi_kendala')
                            ->label('Deskripsi Kendala Gangguan')
                            ->placeholder('Contoh: BGP Down / Flapping, LOS indikasi kabel FO putus di area km 12')
                            ->rows(3)
                            ->columnSpanFull()
                            ->required(),

                        Select::make('activity_log_id')
                            ->label('Tautkan ke Activity Log (Opsional)')
                            ->placeholder('Otomatis dibuatkan tiket baru di Activity Logs...')
                            ->helperText('Jika dibiarkan kosong, sistem akan otomatis mencatatkan gangguan ini ke Activity Logs (Kategori: Metro-E, Status: Open).')
                            ->searchable()
                            ->options(function () {
                                return ActivityLogs::query()
                                    ->latest('id')
                                    ->limit(30)
                                    ->get()
                                    ->mapWithKeys(fn ($log) => [
                                        $log->id => "#{$log->id} - {$log->nama_pelanggan} ({$log->nama_metro} - {$log->status_report})",
                                    ])
                                    ->toArray();
                            })
                            ->getSearchResultsUsing(function (string $search) {
                                return ActivityLogs::query()
                                    ->where('nama_pelanggan', 'like', "%{$search}%")
                                    ->orWhere('nama_metro', 'like', "%{$search}%")
                                    ->orWhere('nomor_ticket', 'like', "%{$search}%")
                                    ->limit(30)
                                    ->get()
                                    ->mapWithKeys(fn ($log) => [
                                        $log->id => "#{$log->id} - {$log->nama_pelanggan} ({$log->nama_metro} - {$log->status_report})",
                                    ])
                                    ->toArray();
                            })
                            ->columnSpanFull(),
                    ]),

                Section::make('Pengaturan Reminder & Pengiriman WhatsApp')
                    ->description('Pesan WhatsApp otomatis dikirim via GoWA ke nomor tujuan berikut setiap interval waktu.')
                    ->icon('heroicon-o-chat-bubble-left-right')
                    ->collapsible()
                    ->schema([
                        Grid::make(2)
                            ->schema([
                                TextInput::make('interval_minutes')
                                    ->label('Interval Pengingat (Menit)')
                                    ->numeric()
                                    ->default(30)
                                    ->suffix('Menit')
                                    ->required()
                                    ->helperText('Sistem akan mengirimkan pesan WhatsApp setiap interval ini selama status masih Open.'),

                                Select::make('status')
                                    ->label('Status Tiket Gangguan')
                                    ->options([
                                        'open'   => 'Open (Pengingat Aktif)',
                                        'closed' => 'Closed (Pengingat Berhenti)',
                                    ])
                                    ->default('open')
                                    ->required(),
                            ]),

                        Textarea::make('wa_recipients')
                            ->label('Nomor Tujuan WhatsApp (Pisahkan dengan koma)')
                            ->default(config('services.gowa.metro_reminder_recipients') ?: '+62 812-7272-7953, +62 838-0634-7718, +62 895-0944-1945, +62 856-4311-1309')
                            ->rows(2)
                            ->columnSpanFull()
                            ->required()
                            ->helperText('Default: +62 812-7272-7953, +62 838-0634-7718, +62 895-0944-1945, +62 856-4311-1309'),

                        Toggle::make('send_immediate_notification')
                            ->label('Kirim Notifikasi WA Sekarang Saat Disimpan')
                            ->default(true)
                            ->dehydrated(false)
                            ->helperText('Langsung kirim pesan WhatsApp pertama ke semua nomor penerima saat tiket dibuat.')
                            ->visibleOn('create'),
                    ]),
            ]);
    }
}

