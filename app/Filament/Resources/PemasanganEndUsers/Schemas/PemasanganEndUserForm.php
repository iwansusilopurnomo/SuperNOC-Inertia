<?php

namespace App\Filament\Resources\PemasanganEndUsers\Schemas;

use Filament\Forms\Components\DateTimePicker;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Forms\Components\Select;

class PemasanganEndUserForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make('Informasi End User')
                    ->icon('heroicon-o-user-circle')
                    ->schema([
                        TextInput::make('nama_enduser')
                            ->label('Nama End User')
                            ->placeholder('Masukkan nama end user')
                            ->required(),

                        Select::make('pop_enduser')
                            ->label('POP Pelanggan')
                            ->native(false)
                            ->options([
                                'Tangerang' => 'Tangerang',
                                'Kebumen' => 'Kebumen',
                                'Karanganyar' => 'Karanganyar',
                                'Palur' => 'Palur',
                            ]),

                        TextInput::make('daerah_enduser')
                            ->label('Daerah Pelanggan')
                            ->placeholder('Masukkan nama daerah'),

                        TextInput::make('telp_enduser')
                            ->label('Nomor Telepon')
                            ->placeholder('Masukkan nomor telepon end user')
                            ->tel(),

                        TextInput::make('alamat_enduser')
                            ->label('Alamat Lengkap')
                            ->placeholder('Masukkan alamat end user')
                            ->columnSpanFull(),
                    ])->columns(2)->columnSpanFull(),

                Section::make('Informasi Layanan')
                    ->icon('heroicon-o-wifi')
                    ->schema([
                        TextInput::make('kapasitas_enduser')
                            ->label('Kapasitas / Paket Internet')
                            ->placeholder('Contoh: 10 Mbps'),

                        TextInput::make('bulanan_enduser')
                            ->label('Biaya Bulanan')
                            ->placeholder('Masukkan biaya bulanan end user'),

                        TextInput::make('pemasangan_enduser')
                            ->label('Biaya Pemasangan')
                            ->placeholder('Masukkan biaya pemasangan'),
                    ])->columns(2)->columnSpanFull(),

                Section::make('Detail Konfigurasi Pelanggan')
                    ->icon('heroicon-o-cog-6-tooth')
                    ->schema([
                        TextInput::make('id_enduser')
                            ->label('ID Pelanggan')
                            ->placeholder('Masukkan ID pelanggan'),

                        TextInput::make('username_enduser')
                            ->label('Username PPPoE/IP Pelanggan')
                            ->placeholder('Masukkan username pelanggan'),

                        Select::make('media_enduser')
                        ->label('Media Pelanggan')
                        ->native(false)
                        ->options([
                            'Modem' => 'Modem',
                            'Radio' => 'Radio',
                            'HTB' => 'HTB',
                        ]),

                        TextInput::make('perangkat_enduser')
                            ->label('Jenis Perangkat')
                            ->placeholder('Contoh: ZTE-F609'),

                        TextInput::make('sn_enduser')
                            ->label('Serial Number Perangkat')
                            ->placeholder('Masukkan serial number perangkat'),
                    ])->columns(2)->columnSpanFull(),

                Section::make('Waktu')
                    ->icon('heroicon-o-clock')
                    ->schema([
                        DateTimePicker::make('request_enduser')
                            ->label('Tanggal Request')
                            ->seconds(false),

                        DateTimePicker::make('active_enduser')
                            ->label('Tanggal Aktif')
                            ->seconds(false),
                    ])->columns(2)->columnSpanFull(),
            ]);
    }
}
