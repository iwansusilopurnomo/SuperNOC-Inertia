<?php

namespace App\Filament\Resources\DataBarangKeluars\Schemas;

use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Schemas\Components\Utilities\Get;

class DataBarangKeluarForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make('Form Input Barang Keluar')
                    ->description('Isi form berikut untuk mencatat barang keluar dari inventory')
                    ->icon('heroicon-o-truck')
                    ->schema([
                        Select::make('data_inventory_id')
                            ->label('Nama Perangkat')
                            ->relationship('inventory', 'nama_perangkat')
                            ->searchable()
                            ->placeholder('Pilih perangkat yang keluar dari inventory.')
                            ->preload()
                            ->live()
                            ->required()
                            ->getOptionLabelFromRecordUsing(fn ($record) => "{$record->nama_perangkat} (Sisa: {$record->jumlah_perangkat})"),

                        TextInput::make('jumlah_keluar')
                            ->label('Jumlah yang Keluar')
                            ->numeric()
                            ->placeholder('Masukkan jumlah perangkat yang keluar.')
                            ->default(null)
                            ->required()
                            ->rules([
                                fn (Get $get): \Closure => function (string $attribute, $value, \Closure $fail) use ($get) {
                                    $inventoryId = $get('data_inventory_id');

                                    if ($inventoryId) {
                                        $stok = \App\Models\DataInventory::find($inventoryId)?->jumlah_perangkat;

                                        if ($value > $stok) {
                                            $fail("Stok tidak mencukupi. Sisa stok saat ini: {$stok}");
                                        }
                                    }
                                },
                            ]),

                        DatePicker::make('tanggal_keluar')
                            ->label('Tanggal Keluar')
                            ->default(null)
                            ->placeholder('Pilih tanggal perangkat keluar.')
                            ->required(),

                        TextInput::make('lokasi_keluar')
                            ->label('Lokasi Tujuan')
                            ->placeholder('Masukkan lokasi tujuan perangkat'),

                        TextInput::make('keterangan_keluar')
                            ->label('Keterangan')
                            ->placeholder('Misal: Untuk kebutuhan maintenance di Site A'),

                        FileUpload::make('foto_keluar')
                            ->label('Foto Perangkat Keluar')
                            ->image()
                            ->directory('barang-keluar/surat')
                            ->maxSize(10240),

                    ])
                    ->columns(2)
                    ->columnSpanFull(),
            ]);
    }
}