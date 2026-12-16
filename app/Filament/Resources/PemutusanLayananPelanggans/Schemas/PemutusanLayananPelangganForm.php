<?php

namespace App\Filament\Resources\PemutusanLayananPelanggans\Schemas;

use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Hidden;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Components\Grid;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Wizard;
use Filament\Schemas\Components\Wizard\Step;
use Filament\Schemas\Schema;

class PemutusanLayananPelangganForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Hidden::make('no_surat'),
                Hidden::make('hal')->default('Permohonan Pemutusan Layanan'),
                Hidden::make('tempat_surat')->default('Sukoharjo'),
                Hidden::make('tanggal_surat')->default(now()->toDateString()),

                Wizard::make([
                    Step::make('Pihak Terkait')
                        ->icon('heroicon-o-building-office-2')
                        ->description('Tujuan & Pengirim')
                        ->schema([
                            Section::make('Vendor Tujuan & Layanan')
                                ->schema([
                                    Select::make('vendor_tujuan_id')
                                        ->label('Kepada Yth. (Vendor Tujuan)')
                                        ->relationship('vendorTujuan', 'nama_vendor')
                                        ->searchable()
                                        ->preload()
                                        ->required()
                                        ->helperText('Pilih PT penerima surat.'),
                                        
                                    Select::make('vendor_layanan_id')
                                        ->label('Vendor Layanan (Yang Diputus)')
                                        ->relationship('vendorLayanan', 'nama_vendor')
                                        ->searchable()
                                        ->preload()
                                        ->required()
                                        ->helperText('Pilih PT penyedia layanan internet.'),
                                ])->columns(2),

                            Section::make('Data Pemohon (Pihak Pertama)')
                                ->description('Pihak yang bertanda tangan.')
                                ->collapsed()
                                ->schema([
                                    Select::make('nama_pelanggan')
                        ->label('Nama Pelanggan')
                        ->placeholder('Pilih reseller...')
                        ->required()
                        ->searchable()
                        ->live()
                        ->getSearchResultsUsing(function (string $search): array {
                            $page = new \App\Filament\Pages\DaftarReseller();

                            return $page->getResellerData()
                                ->filter(fn ($item) => str_contains(strtolower  ((string)$item['name']), strtolower($search)))
                                ->pluck('name', 'name')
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
                        })
                        ->dehydrated(),
                                    TextInput::make('nama_pemohon')
                                        ->label('Nama Pemohon')
                                        ->placeholder('Nama lengkap pemohon')
                                        ->default('Bravo Drajat Niti Totowibowo')
                                        ->required(),
                                    TextInput::make('jabatan_pemohon')
                                        ->label('Jabatan')
                                        ->placeholder('Contoh: Direktur')
                                        ->default('Direktur')
                                        ->required(),
                                    TextInput::make('perusahaan_pemohon')
                                        ->label('Perusahaan')
                                        ->placeholder('Nama perusahaan pemohon')
                                        ->default('PT. Global Media Data Prima')
                                        ->required(),
                                    TextInput::make('telp_pemohon')
                                        ->label('Telepon')
                                        ->placeholder('Contoh: 027-15723699')
                                        ->default('027-15723699')
                                        ->required(),
                                    Textarea::make('alamat_pemohon')
                                        ->label('Alamat Pemohon')
                                        ->placeholder('Alamat lengkap pemohon')
                                        ->default('Kawasan Bisnis Terpadu The Park, Jl Soekarno Blok.C, Madegondo, Grogol, Kabupaten Sukoharjo Provinsi Jawa Tengah')
                                        ->columnSpanFull()
                                        ->required(),
                                ])->columns(2),
                        ]),

                    Step::make('Rincian Layanan')
                        ->icon('heroicon-o-wrench-screwdriver')
                        ->description('Spesifikasi Terminate')
                        ->schema([
                            Grid::make(2)->schema([
                                TextInput::make('jenis_layanan')
                                    ->label('Nama Layanan')
                                    ->placeholder('Contoh: Metro')
                                    ->required(),
                                    
                                TextInput::make('kecepatan')
                                    ->label('Bandwidth')
                                    ->placeholder('Contoh: 200 Mbps')
                                    ->required(),
                                    
                                DatePicker::make('tanggal_terminate')
                                    ->label('Tanggal Berhenti (Terminate)')
                                    ->placeholder('Pilih tanggal layanan berhenti')
                                    ->native(false)
                                    ->displayFormat('d F Y')
                                    ->required(),
                                    
                                TextInput::make('alasan')
                                    ->label('Alasan Pemutusan')
                                    ->placeholder('Contoh: Koneksi Sudah Tidak Terpakai')
                                    ->required(),
                            ]),
                            
                            Grid::make(2)->schema([
                                TextInput::make('lokasi_pemasangan')
                                ->label('Lokasi Pemasangan')
                                ->placeholder('Alamat lengkap lokasi pemasangan layanan')
                                ->required(),
                                // ->columnSpanFull(),

                            TextInput::make('sid_pelanggan')
                                ->label('SID Pelanggan')
                                ->placeholder('SID Layanan Pelanggan'),
                                // ->required(),
                            ]),
                                
                            Textarea::make('note')
                                ->label('Catatan Tambahan (Note)')
                                ->placeholder('Opsional: Instruksi untuk finance/admin lain...')
                                ->columnSpanFull(),
                        ]),
                ])
                ->columnSpanFull()
                ->skippable(false)
            ]);
    }
}