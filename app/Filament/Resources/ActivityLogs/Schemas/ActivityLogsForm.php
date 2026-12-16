<?php

namespace App\Filament\Resources\ActivityLogs\Schemas;

// use App\Pages\DaftarReseller;
use Filament\Forms\Components\DateTimePicker;
use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Components\Group;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;

class ActivityLogsForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make('Informasi Pelanggan & Gangguan')
                ->icon('heroicon-o-user-circle')
                ->schema([
                    Select::make('nama_pelanggan')
                        ->label('Nama Pelanggan')
                        ->placeholder('Pilih reseller...')
                        ->required()
                        ->searchable()
                        ->getSearchResultsUsing(function (string $search): array {
                            return \App\Filament\Pages\DaftarReseller::getResellerData()
                                ->filter(fn ($item) =>
                                    str_contains(strtolower((string)($item['full_name'] ?? '')), strtolower($search)) ||
                                    str_contains(strtolower((string)($item['name'] ?? '')), strtolower($search))
                                )
                                ->pluck('full_name', 'full_name')
                                ->toArray();
                        })
                        ->getOptionLabelUsing(fn ($value): ?string => $value)
                        ->createOptionForm([
                            \Filament\Forms\Components\TextInput::make('name')
                                ->label('Nama Pelanggan Baru')
                                ->required(),
                        ])
                        ->createOptionUsing(function (array $data): string {
                            return $data['name'];
                        }),


                        Select::make('issue_category')
                        ->label('Issue Category')
                        ->native(false)
                        ->required()
                        ->options([
                            'Helpdesk' => 'Helpdesk',
                            'Metro-E' => 'Metro-E',
                            'Internal' => 'Internal',
                            'Problem GMDP' => 'Problem GMDP',
                            'Problem DatakomNAP' => 'Problem DatakomNAP',
                            'Trial' => 'Trial',
                            'Upgrade' => 'Upgrade',
                            'Downgrade' => 'Downgrade',
                            'Aktivasi' => 'Aktivasi',
                            'IPLC/Upstream' => 'IPLC/Upstream',
                        ]),

                    TextInput::make('issue_description')
                        ->label('Deskripsi Gangguan')
                        ->placeholder('Jelaskan detail masalah, misal: Link Down, Latency Tinggi, atau Request Firewall')
                        ->required()
                        ->columnSpanFull(),
                ])->columns(2)->columnSpanFull(),

                Section::make('Waktu & Durasi Gangguan')
                ->icon('heroicon-o-clock')
                ->schema([
                    DateTimePicker::make('time_start')
                        ->label('Waktu Mulai')
                        ->required()
                        ->seconds(false),

                    DateTimePicker::make('time_resolved')
                        ->label('Waktu Selesai')
                        ->seconds(false)
                        ->live()
                        ->afterStateUpdated(function (callable $get, callable $set) {
                            $start = $get('time_start');
                            $end = $get('time_resolved');
                            if ($start && $end) {
                                $minutes = \Carbon\Carbon::parse($start)->diffInMinutes(\Carbon\Carbon::parse($end));
                                $set('duration', max(0, $minutes));
                            }
                        }),

                    TextInput::make('duration')
                        ->label('Durasi (Menit)')
                        ->disabled()
                        ->placeholder('Otomatis dihitung')
                        ->numeric()
                        ->readonly(),

                    DateTimePicker::make('rfo_sent_at')
                        ->label('Waktu RFO Vendor Dikirim')
                        ->placeholder('Pilih waktu RFO dikirim oleh vendor')
                        ->helperText('Kapan dokumen RFO dikirimkan oleh pihak vendor.')
                        ->seconds(false),
                ])->columns(2)->columnSpanFull(),

                Section::make('Konfigurasi Perubahan')
                ->icon('heroicon-o-cog-6-tooth')
                ->schema([
                    Toggle::make('has_change')
                        ->label('Apakah ada perubahan perangkat/konfigurasi?')
                        ->live()
                        ->default(false),

                    Group::make()
                        ->schema([
                            Repeater::make('nama_router')
                                ->label('Identity Router')
                                ->schema([
                                    TextInput::make('nama_router')->required()->placeholder('Contoh: RO-TANGERANG-01')->hiddenLabel(),
                                ])
                                ->grid(2)->columnSpanFull()->addActionLabel('Tambahkan Router'),

                            Repeater::make('ip_router')
                                ->label('IP Address Router')
                                ->schema([
                                    TextInput::make('ip_router')->required()->placeholder('Contoh: 103.x.x.x')->hiddenLabel(),
                                ])
                                ->grid(2)->columnSpanFull()->addActionLabel('Tambahkan IP'),

                            Repeater::make('detail_perubahan')
                                ->label('Detail Perubahan')
                                ->schema([
                                    TextInput::make('detail_perubahan')->required()->placeholder('Contoh: Ganti SFP')->hiddenLabel(),
                                ])
                                ->grid(2)->columnSpanFull()->addActionLabel('Tambahkan Detail'),
                        ])
                        ->visible(fn (callable $get) => $get('has_change'))
                        ->columnSpanFull(),
                ])->columns(1)->columnSpanFull(),

                Section::make('Penanganan & Analisis')
                ->icon('heroicon-o-wrench-screwdriver')
                ->schema([
                    TextInput::make('action_repair')->label('Tindakan Perbaikan')->placeholder('Contoh: Splising kabel')->columnSpanFull(),
                    TextInput::make('analysis')->label('Analisa Gangguan')->placeholder('Penyebab gangguan'),
                    TextInput::make('nomor_ticket')
                            ->label('Nomor Ticket')
                            ->placeholder('Masukkan nomor ticket jika gangguan metro down'),
                            // ->columnSpan(1),
                ])->columns(2)->columnSpanFull(),

            Section::make('Lokasi & Status')
                ->icon('heroicon-o-map-pin')
                ->schema([
                    TextInput::make('nama_noc')->placeholder('Nama Petugas')->label('Nama NOC'),
                    TextInput::make('nama_metro')
                        ->label('Nama Vendor Metro')
                        ->placeholder('Vendor Metro (Contoh: iForte, FiberStar, ICON+, Telkom)')
                        ->live(onBlur: true)
                        ->afterStateUpdated(function ($state, callable $set) {
                            if ($state) {
                                $normalized = \App\Models\ActivityLogs::normalizeNamaMetro((string) $state);
                                if ($normalized !== $state) {
                                    $set('nama_metro', $normalized);
                                }
                            }
                        })
                        ->dehydrateStateUsing(fn ($state) => \App\Models\ActivityLogs::normalizeNamaMetro($state)),
                    TextInput::make('site_metro')->placeholder('Lokasi Metro')->label('Site / Lokasi Metro'),
                    Select::make('status_report')
                        ->label('Status')
                        ->options(['Open' => 'Open', 'Closed' => 'Closed'])
                        ->required()->native(false),
                ])->columns(2)->columnSpanFull(),

            ]);
    }
}
