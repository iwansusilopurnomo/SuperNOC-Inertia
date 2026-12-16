<?php

namespace App\Filament\Resources\DataInventories\Schemas;

use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;

class DataInventoryForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make('Informasi Barang Masuk')
                    ->icon('heroicon-o-archive-box-arrow-down')
                    ->description('Form untuk menambahkan atau mengedit data barang masuk ke dalam inventaris.')
                    ->schema([
                        TextInput::make('nama_perangkat')
                            ->label('Nama Perangkat')
                            ->placeholder('Masukkan nama perangkat yang masuk')
                            ->required(),
                        Select::make('kategori_perangkat')
                            ->label('Kategori Perangkat')
                            ->options([
                                'Router' => 'Router',
                                'Switch' => 'Switch',
                                'Server' => 'Server',
                                'SFP1G' => 'SFP1G',
                                'SFP10G' => 'SFP10G',
                                'QSFP40G' => 'QSFP40G',
                                'QSFP100G-CWDM4' => 'QSFP100G-CWDM4',
                                'QSFP100G-LR4' => 'QSFP100G-LR4',
                                'Kabel Patch Core' => 'Kabel Patch Core',
                            ])
                            ->default(null)
                            ->searchable()
                            ->preload()
                            ->native(false)
                            ->placeholder('Pilih kategori perangkat'),
                        TextInput::make('vendor_perangkat')
                            ->label('Vendor Perangkat')
                            ->placeholder('Masukkan nama vendor perangkat'),
                        TextInput::make('tipe_perangkat')
                            ->label('Tipe/Model Perangkat')
                            ->placeholder('Masukkan tipe atau model perangkat'),
                        TextInput::make('sn_perangkat')
                            ->label('Serial Number')
                            ->placeholder('Masukkan serial number perangkat'),
                        TextInput::make('jumlah_perangkat')
                            ->label('Jumlah')
                            ->placeholder('Masukkan jumlah perangkat yang masuk')
                            ->numeric(),
                    ])->columns(2)->columnSpanFull(),
                Section::make('Status & Keterangan')
                    ->icon('heroicon-o-information-circle')
                    ->description('Informasi tambahan mengenai status perangkat dan keterangan lainnya.')
                    ->schema([
                        TextInput::make('lokasi_perangkat')
                            ->label('Lokasi Perangkat')
                            ->placeholder('Masukkan lokasi penyimpanan perangkat'),
                        Select::make('status_perangkat')
                            ->label('Status Perangkat')
                            ->options([
                                'Aktif' => 'Aktif',
                                'Backup' => 'Backup',
                                'Rusak' => 'Rusak',
                                'Idle' => 'Idle',
                            ])
                            ->default(null)
                            ->searchable()
                            ->preload()
                            ->native(false)
                            ->placeholder('Pilih status perangkat'),
                        DatePicker::make('tanggal_perangkat')
                            ->label('Tanggal Masuk')
                            ->placeholder('Pilih tanggal masuk perangkat')
                            ->native(false)
                            ->displayFormat('d/m/Y')
                            ->required(),
                        TextInput::make('keterangan_perangkat')
                            ->label('Keterangan Perangkat')
                            ->placeholder('Masukkan keterangan tambahan mengenai perangkat')
                            ->nullable(),
                    ])->columns(2)->columnSpanFull(),
            ]);
    }
}
