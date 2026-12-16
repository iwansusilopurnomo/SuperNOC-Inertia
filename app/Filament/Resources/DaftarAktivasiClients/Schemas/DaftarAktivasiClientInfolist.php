<?php

namespace App\Filament\Resources\DaftarAktivasiClients\Schemas;

use Filament\Infolists\Components\IconEntry;
use Filament\Infolists\Components\ImageEntry;
use Filament\Infolists\Components\TextEntry;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;

class DaftarAktivasiClientInfolist
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make('Data Pelanggan & Layanan')
                    ->icon('heroicon-o-user')
                    ->collapsible()
                    ->schema([
                        TextEntry::make('nama_pelanggan')->label('Nama Pelanggan'),
                        TextEntry::make('nama_layanan')->label('Nama Layanan'),
                        TextEntry::make('kapasitas_layanan')->label('Kapasitas Layanan'),
                        TextEntry::make('vlan_id')->label('VLAN ID'),
                    ])->columns(2),

                Section::make('Informasi Metro')
                    ->icon('heroicon-o-building-office-2')
                    ->collapsible()
                    ->schema([
                        TextEntry::make('nama_metro')->label('Nama Metro'),
                        TextEntry::make('site_metro')->label('Site Metro'),
                        TextEntry::make('kapasitas_metro')->label('Kapasitas Metro'),
                    ])->columns(3),

                Section::make('Konfigurasi Router & Monitoring')
                    ->icon('heroicon-o-shield-check')
                    ->collapsible()
                    ->schema([
                        IconEntry::make('use_firewall_drop_port_scan')
                            ->label('Firewall Drop Port Scan')
                            ->boolean(),
                        ImageEntry::make('screenshot_drop_port_scan')
                            ->label('Screenshot Drop Port Scan')
                            ->disk('public')
                            ->visible(fn ($record) => $record->use_firewall_drop_port_scan),

                        IconEntry::make('use_mac_telnet_config')
                            ->label('Mac Telnet Config')
                            ->boolean(),
                        ImageEntry::make('screenshot_mac_telnet')
                            ->label('Screenshot Mac Telnet')
                            ->disk('public')
                            ->visible(fn ($record) => $record->use_mac_telnet_config),

                        IconEntry::make('use_ip_service')
                            ->label('IP Service')
                            ->boolean(),
                        TextEntry::make('ip_service')
                            ->label('IP Service')
                            ->visible(fn ($record) => $record->use_ip_service),
                        ImageEntry::make('screenshot_ip_service')
                            ->label('Screenshot IP Service')
                            ->disk('public')
                            ->visible(fn ($record) => $record->use_ip_service),

                        IconEntry::make('use_backup_router')
                            ->label('Backup Router')
                            ->boolean(),
                        ImageEntry::make('screenshot_backup_router')
                            ->label('Screenshot Backup Router')
                            ->disk('public')
                            ->visible(fn ($record) => $record->use_backup_router),

                        IconEntry::make('use_port_knocking')
                            ->label('Port Knocking')
                            ->boolean(),
                        TextEntry::make('port_knocking')
                            ->label('Port Knocking Value')
                            ->visible(fn ($record) => $record->use_port_knocking),
                        ImageEntry::make('screenshot_port_knocking')
                            ->label('Screenshot Port Knocking')
                            ->disk('public')
                            ->visible(fn ($record) => $record->use_port_knocking),

                        IconEntry::make('use_romon')
                            ->label('RoMon')
                            ->boolean(),
                        TextEntry::make('router_gateway_romon')
                            ->label('Gateway RoMon')
                            ->visible(fn ($record) => $record->use_romon),
                        TextEntry::make('password_romon')
                            ->label('Password RoMon')
                            ->copyable()
                            ->visible(fn ($record) => $record->use_romon),

                        TextEntry::make('username_router')->label('Username Router'),
                        TextEntry::make('password_router')
                            ->label('Password Router')
                            ->copyable(),
                    ])->columns(2),
                    Section::make('Monitoring')
    ->icon('heroicon-o-computer-desktop')
    ->collapsible()
    ->description('Pengaturan akun MRTG dan upload screenshot monitoring.')
    ->schema([
        TextEntry::make('username_mrtg')->label('Username MRTG'),
        TextEntry::make('password_mrtg')
            ->label('Password MRTG')
            ->copyable(),
        ImageEntry::make('screenshot_the_dude')
            ->label('Screenshot Monitoring The Dude')
            ->disk('public'),
        ImageEntry::make('screenshot_mrtg')
            ->label('Screenshot Traffic MRTG')
            ->disk('public'),
    ])->columns(2),

Section::make('Lainnya')
    ->icon('heroicon-o-chat-bubble-left-ellipsis')
    ->collapsible()
    ->description('Catatan tambahan, troubleshooting, atau informasi lain terkait aktivasi client.')
    ->schema([
        TextEntry::make('activation_date')
    ->label('Tanggal Aktivasi atau Layanan Aktif')
    ->dateTime('d M Y H:i'),
        TextEntry::make('keterangan_lainnya')
            ->label('Keterangan Lainnya')
            ->columnSpanFull(),
    ])->columns(1),
            ]);
    }
}