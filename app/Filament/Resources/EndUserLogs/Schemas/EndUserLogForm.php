<?php

namespace App\Filament\Resources\EndUserLogs\Schemas;

use Filament\Forms\Components\DateTimePicker;
use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Components\Group;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;

class EndUserLogForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make('Informasi End User & Gangguan')
                ->icon('heroicon-o-user-circle')
                ->schema([
                    TextInput::make('nama_enduser')
                        ->label('Nama End User')
                        ->placeholder('Masukkan nama atau id end user')
                        ->required(),

                    Select::make('nama_pop')
                        ->label('Nama POP Pelanggan')
                        ->native(false)
                        ->options([
                            'Tangerang' => 'Tangerang',
                            'Kebumen' => 'Kebumen',
                            'Karanganyar' => 'Karanganyar',
                            'Palur' => 'Palur',
                        ]),

                    TextInput::make('nama_daerah')
                        ->label('Daerah Pelanggan')
                        ->placeholder('Masukkan nama daerah'),

                    Select::make('kendala_enduser')
                        ->label('Kendala Pelanggan')
                        ->native(false)
                        ->required()
                        ->options([
                            'Internet Down' => 'Internet Down',
                            'Internet Lambat' => 'Internet Lambat',
                            'Intermittent' => 'Intermittent',
                            'Request Konfigurasi' => 'Request Konfigurasi',
                            'Aktivasi' => 'Aktivasi',
                            'Lainnya' => 'Lainnya',
                        ]),

                    Select::make('media_enduser')
                        ->label('Media Pelanggan')
                        ->native(false)
                        ->options([
                            'Modem' => 'Modem',
                            'Radio' => 'Radio',
                            'HTB' => 'HTB',
                        ]),

                    TextInput::make('ip_enduser')
                        ->label('IP Address Pelanggan')
                        ->placeholder('Masukkan IP Address atau PPPoE Pelanggan'),
                        // ->columnSpanFull(),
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
                ])->columns(3)->columnSpanFull(),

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
                    TextInput::make('detail_kendala')
                        ->label('Detail Kendala')
                        ->placeholder('Jelaskan detail kendala yang dialami pelanggan'),
                        // ->columnSpanFull(),
                    TextInput::make('analisa_kendala')
                        ->label('Analisa Kendala')
                        ->placeholder('Penyebab kendala pelanggan'),
                    TextInput::make('detail_perbaikan')
                        ->label('Detail Perbaikan')
                        ->placeholder('Contoh: Reset ONT, ganti kabel')
                        ->columnSpanFull(),
                ])->columns(2)->columnSpanFull(),

                Section::make('Petugas & Status')
                ->icon('heroicon-o-map-pin')
                ->schema([
                    TextInput::make('nama_noc')
                        ->placeholder('Nama Petugas')
                        ->label('Nama NOC'),
                    Select::make('status_kendala')
                        ->label('Status')
                        ->options(['Open' => 'Open', 'Closed' => 'Closed'])
                        ->required()
                        ->native(false),
                ])->columns(2)->columnSpanFull(),
            ]);
    }
}
