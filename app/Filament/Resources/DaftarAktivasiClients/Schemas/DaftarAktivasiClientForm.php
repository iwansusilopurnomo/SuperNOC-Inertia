<?php

namespace App\Filament\Resources\DaftarAktivasiClients\Schemas;

use Filament\Forms\Components\DateTimePicker;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Components\Grid;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;

class DaftarAktivasiClientForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make('Data Pelanggan & Layanan')
                    ->description('Informasi utama terkait pelanggan dan jenis  layanan yang diaktifkan.')
                    ->icon('heroicon-o-user')
                    ->collapsible()
                    ->schema([
                        TextInput::make('nama_pelanggan')
                            ->label('Nama Pelanggan')
                            ->required()
                            ->placeholder('Masukkan nama pelanggan'),
                        TextInput::make('nama_layanan')
                            ->label('Nama Layanan')
                            ->required()
                            ->placeholder('Masukkan layanan pelanggan'),
                        TextInput::make('kapasitas_layanan')
                            ->label('Kapasitas Layanan')
                            ->required()
                            ->placeholder('Masukkan kapasitas layanan pelanggan'),
                        TextInput::make('vlan_id')
                            ->label('VLAN ID')
                            ->required()
                            ->placeholder('Masukkan vlan-id layanan pelanggan'),
                    ])->columns(2)->columnSpanFull(),

                Section::make('Informasi Metro')
                    ->description('Detail lokasi dan kapasitas metro untuk koneksi layanan.')
                    ->icon('heroicon-o-building-office-2')
                    ->collapsible()
                    ->schema([
                        TextInput::make('nama_metro')
                            ->label('Nama Vendor Metro')
                            ->required()
                            ->placeholder('Masukkan nama vendor metro'),
                        TextInput::make('site_metro')
                            ->label('Nama Site Metro')
                            ->required()
                            ->placeholder('Masukkan nama site metro pelanggan'),
                        TextInput::make('kapasitas_metro')
                            ->label('Kapasitas Metro')
                            ->required()
                            ->placeholder('Masukkan kapasitas metro pelanggan'),
                    ])->columns(3)->columnSpanFull(),

                Section::make('Konfigurasi Router & Monitoring')
                    ->description('Pengaturan firewall, port scan, IP service, backup router, port knocking, RoMon, dan kredensial router.')
                    ->icon('heroicon-o-shield-check')
                    ->collapsible()
                    ->schema([
                        Grid::make(1)->schema([
                            Toggle::make('use_firewall_drop_port_scan')
                                ->label('Menggunakan Firewall Drop Port Scan?')
                                ->reactive(),
                            FileUpload::make('screenshot_drop_port_scan')
                                ->label('Upload Screenshot Drop Port Scan')
                                ->image()
                                ->disk('public')
                                ->directory('monitoring/screenshots')
                                ->maxSize(10240)
                                ->visible(fn (callable $get) => $get    ('use_firewall_drop_port_scan'))
                                ->helperText('PNG/JPG. Maks 10 MB.'),
                        ]),

                        Grid::make(1)->schema([
                            Toggle::make('use_mac_telnet_config')
                            ->label('Mac Telnet Configuration')
                            ->reactive(),
                        FileUpload::make('screenshot_mac_telnet')
                            ->label('Upload Screenshot Mac Telnet')
                            ->image()
                            ->disk('public')
                            ->directory('monitoring/screenshots')
                            ->maxSize(10240)
                            ->visible(fn (callable $get) => $get('use_mac_telnet_config'))
                            ->helperText('Jika ada, upload screenshot konfigurasi MAC/Telnet.'),
                        ]),

                        Grid::make(1)->schema([
                            Toggle::make('use_ip_service')
                            ->label('Menggunakan IP Service')
                            ->reactive(),
                        TextInput::make('ip_service')
                            ->label('IP Service')
                            ->placeholder('Contoh: 10.10.10.1/24 atau 192.0.2.10')
                            ->visible(fn (callable $get) => $get('use_ip_service')),
                        FileUpload::make('screenshot_ip_service')
                            ->label('Upload Screenshot IP Service')
                            ->image()
                            ->disk('public')
                            ->directory('monitoring/screenshots')
                            ->maxSize(10240)
                            ->visible(fn (callable $get) => $get('use_ip_service'))
                            ->helperText('Dokumentasi pengaturan IP service.'),
                        ]),

                        Grid::make(1)->schema([
                            Toggle::make('use_backup_router')
                            ->label('Menggunakan Backup Router (Opsional)')
                            ->reactive(),
                        FileUpload::make('screenshot_backup_router')
                            ->label('Upload Screenshot Backup Router')
                            ->image()
                            ->disk('public')
                            ->directory('monitoring/screenshots')
                            ->maxSize(10240)
                            ->visible(fn (callable $get) => $get('use_backup_router')),
                        ]),

                        Grid::make(1)->schema([
                            Toggle::make('use_port_knocking')
                            ->label('Menggunakan Port Knocking (Opsional)')
                            ->reactive(),
                        FileUpload::make('screenshot_port_knocking')
                            ->label('Upload Screenshot Port Knocking')
                            ->image()
                            ->disk('public')
                            ->directory('monitoring/screenshots')
                            ->maxSize(10240)
                            ->visible(fn (callable $get) => $get('use_port_knocking')),
                        TextInput::make('port_knocking')
                            ->label('Port Knocking')
                            ->placeholder('Contoh: 7000,8000 atau script/sequence')
                            ->visible(fn (callable $get) => $get('use_port_knocking'))
                            ->columnSpanFull(),
                        ]),

                        Grid::make(1)->schema([
                            Toggle::make('use_romon')
                            ->label('Menggunakan RoMon')
                            ->reactive(),
                        TextInput::make('router_gateway_romon')
                            ->label('Router Gateway RoMon')
                            ->placeholder('Contoh: CORE.GMDP.5.IDC3D.AU126')
                            ->visible(fn (callable $get) => $get('use_romon')),
                        TextInput::make('password_romon')
                            ->label('Password RoMon')
                            ->placeholder('Masukkan password RoMon')
                            ->visible(fn (callable $get) => $get('use_romon')),
                        ]),

                        TextInput::make('username_router')
                            ->label('Username Router')
                            ->placeholder('Masukkan username router'),

                        TextInput::make('password_router')
                            ->label('Password Router')
                            ->placeholder('Masukkan password router'),
                    ])->columns(2)->columnSpanFull(),

                    Section::make('Monitoring')
                    ->icon('heroicon-o-computer-desktop')
                    ->description('Pengaturan akun MRTG dan upload screenshot monitoring.')
                    ->schema([
                        TextInput::make('username_mrtg')
                            ->label('Username MRTG')
                            ->required(),
                        TextInput::make('password_mrtg')
                            ->label('Password MRTG')
                            ->required(),
                        FileUpload::make('screenshot_the_dude')
                            ->label('Upload Screenshot Monitoring The Dude')
                            ->image()
                            ->disk('public')
                            ->directory('monitoring/screenshots')
                            ->maxSize(10240)
                            ->imagePreviewHeight(300),
                        FileUpload::make('screenshot_mrtg')
                            ->label('Upload Screenshot Traffic MRTG')
                            ->image()
                            ->disk('public')
                            ->directory('monitoring/screenshots')
                            ->maxSize(10240)
                            ->imagePreviewHeight(300),
                    ])->columns(2)->columnSpanFull(),

                    Section::make('Lainnya')
                    ->icon('heroicon-o-chat-bubble-left-ellipsis')
                    ->description('Catatan tambahan, troubleshooting, atau informasi lain terkait aktivasi client.')
                    ->schema([
                        DateTimePicker::make('activation_date')
                        ->label('Tanggal Aktivasi atau Layanan Aktif')
                        ->required()
                        ->seconds(false),
                        Textarea::make('keterangan_lainnya')
                            ->label('Keterangan Lainnya')
                            ->rows(4)
                            ->placeholder('Catatan tambahan, troubleshooting, dsb.')
                            ->columnSpanFull(),
                    ])->columns(1)->columnSpanFull(),
            ]);
    }
}
