<?php

namespace App\Filament\Resources\PerubahanDataPelanggans\Schemas;

use App\Filament\Pages\DaftarReseller;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\Hidden;
use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Illuminate\Support\Facades\Auth;

class PerubahanDataPelangganForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make('Data Sebelum Perubahan')
                    ->columns(4)
                    ->schema([
                        Select::make('nama_pelanggan_lama')
                            ->label('Nama Pelanggan')
                            ->placeholder('Cari nama pelanggan...')
                            ->searchable()
                            ->live()
                            ->getSearchResultsUsing(function (string $search): array {
                                return DaftarReseller::getResellerData()
                                    ->filter(fn ($item) => str_contains(strtolower((string) ($item['name'] ?? '')), strtolower($search)))
                                    ->pluck('name', 'name')
                                    ->toArray();
                            })
                            ->getOptionLabelUsing(fn ($value) => (string) $value)
                            ->afterStateUpdated(function (callable $set, $state) {
                                if (! $state) {
                                    $set('id_pelanggan_lama', null);
                                    $set('nama_pelanggan_lama', null);
                                    $set('alamat_pelanggan_lama', null);
                                    $set('pic_lama', null);
                                    $set('handphone_lama', null);
                                    $set('npwp_lama', null);
                                    $set('id_pelanggan_baru', null);
                                    $set('nama_pelanggan_baru', null);
                                    $set('alamat_pelanggan_baru', null);
                                    $set('pic_baru', null);
                                    $set('handphone_baru', null);
                                    $set('npwp_baru', null);

                                    return;
                                }

                                $res = DaftarReseller::getResellerData()
                                    ->first(fn($r) => trim((string)($r['name'] ?? '')) === (string)$state);

                                if (! $res) {
                                    return;
                                }

                                $set('id_pelanggan_lama', $res['id'] ?? null);
                                $set('nama_pelanggan_lama', $res['name'] ?? null);
                                $set('alamat_pelanggan_lama', $res['address'] ?? null);
                                $set('pic_lama', $res['owner_name'] ?? null);
                                $set('handphone_lama', $res['phone'] ?? null);
                                $set('npwp_lama', $res['npwp'] ?? null);

                                $set('id_pelanggan_baru', $res['id'] ?? null);
                                $set('nama_pelanggan_baru', $res['name'] ?? null);
                                $set('alamat_pelanggan_baru', $res['address'] ?? null);
                                $set('pic_baru', $res['owner_name'] ?? null);
                                $set('handphone_baru', $res['phone'] ?? null);
                                $set('npwp_baru', $res['npwp'] ?? null);
                                $set('biaya_instalasi_baru', []);
                                $set('biaya_bulanan_baru', []);
                            })
                            ->dehydrated(),

                        TextInput::make('id_pelanggan_lama')
                            ->label('ID Pelanggan')
                            ->placeholder('Contoh: SUB481')
                            ->disabled()
                            ->dehydrated(),

                        TextInput::make('alamat_pelanggan_lama')
                            ->label('Alamat Pelanggan')
                            ->placeholder('Alamat pelanggan akan terisi otomatis')
                            ->disabled()
                            ->dehydrated(),

                        TextInput::make('pic_lama')
                            ->label('PIC Terkait')
                            ->placeholder('PIC akan terisi otomatis')
                            ->disabled()
                            ->dehydrated(),

                        TextInput::make('handphone_lama')
                            ->label('Handphone')
                            ->placeholder('Contoh: 085229919268')
                            ->disabled()
                            ->dehydrated(),

                        TextInput::make('alamat_instalasi_lama')
                            ->label('Alamat Instalasi')
                            ->placeholder('Masukkan alamat instalasi lama')
                            // ->disabled()
                            ->dehydrated(),

                        TextInput::make('npwp_lama')
                            ->label('NPWP')
                            ->placeholder('Contoh: 12.345.678.9-012.345')
                            // ->disabled()
                            ->dehydrated(),

                        TextInput::make('jabatan_lama')
                            ->label('Jabatan')
                            ->placeholder('Contoh: Pemilik')
                            // ->disabled()
                            ->required()
                            ->dehydrated(),

                        TextInput::make('ext_lama')
                            ->label('Ext')
                            ->placeholder('Contoh: 123')
                            // ->disabled()
                            ->dehydrated(),

                        TextInput::make('telp_kantor_lama')
                            ->label('Telepon Kantor')
                            ->placeholder('Contoh: 021-12345678')
                            // ->disabled()
                            ->dehydrated(),

                        TextInput::make('email_lama')
                            ->label('Email')
                            ->placeholder('Contoh: info@pelanggan.id')
                            // ->disabled()
                            ->dehydrated(),

                        TextInput::make('media_lama')
                            ->label('Media')
                            ->placeholder('Contoh: FO')
                            // ->disabled()
                            ->required()
                            ->dehydrated(),

                        Repeater::make('layanan_lama')
                            ->label('Jenis Layanan')
                            ->schema([
                                TextInput::make('item')
                                    ->label('')
                                    ->placeholder('Contoh: MIX')
                                    ->required(),
                            ])
                            ->columnSpan(2)
                            ->defaultItems(1)
                            ->addActionLabel('Tambah Layanan')
                            ->dehydrated(),

                        Repeater::make('kecepatan_lama')
                            ->label('Kecepatan')
                            ->schema([
                                TextInput::make('item')
                                    ->label('')
                                    ->placeholder('Contoh: 30')
                                    ->required()
                                    ->prefix('Mbps')
                                    ->live(onBlur: true)
                                    ->afterStateUpdated(function (callable $set, $state) {
                                        $numeric = preg_replace('/\D/', '', (string) $state);
                                        $set('item', $numeric === '' ? '' : $numeric);
                                    })
                                    ->dehydrateStateUsing(fn($state) => preg_replace('/\D/', '', (string) $state)),
                            ])
                            ->columnSpan(2)
                            ->defaultItems(1)
                            ->addActionLabel('Tambah Kecepatan')
                            ->dehydrated(),

                        Repeater::make('biaya_instalasi_lama')
                            ->label('Biaya Installasi')
                            ->schema([
                                TextInput::make('item')
                                    ->label('')
                                    ->placeholder('Contoh: 500000')
                                    ->prefix('Rp')
                                    ->live(onBlur: true)
                                    ->formatStateUsing(fn($state) => $state === null || $state === '' ? '' : number_format((int) preg_replace('/\D/', '', (string) $state), 0, ',', '.'))
                                    ->afterStateUpdated(function (callable $set, $state) {
                                        $numeric = preg_replace('/\D/', '', (string) $state);
                                        $formatted = $numeric === '' ? '' : number_format((int) $numeric, 0, ',', '.');
                                        $set('item', $formatted);
                                    })
                                    ->dehydrateStateUsing(fn($state) => preg_replace('/\D/', '', (string) $state)),
                            ])
                            ->columnSpan(2)
                            ->defaultItems(1)
                            ->addActionLabel('Tambah Biaya Instalasi')
                            ->dehydrated(),

                        Repeater::make('biaya_bulanan_lama')
                            ->label('Biaya Bulanan')
                            ->schema([
                                TextInput::make('item')
                                    ->label('')
                                    ->placeholder('Contoh: 300000')
                                    ->required()
                                    ->prefix('Rp')
                                    ->live(onBlur: true)
                                    ->formatStateUsing(fn($state) => $state === null || $state === '' ? '' : number_format((int) preg_replace('/\D/', '', (string) $state), 0, ',', '.'))
                                    ->afterStateUpdated(function (callable $set, $state) {
                                        $numeric = preg_replace('/\D/', '', (string) $state);
                                        $formatted = $numeric === '' ? '' : number_format((int) $numeric, 0, ',', '.');
                                        $set('item', $formatted);
                                    })
                                    ->dehydrateStateUsing(fn($state) => preg_replace('/\D/', '', (string) $state)),
                            ])
                            ->columnSpan(2)
                            ->defaultItems(1)
                            ->addActionLabel('Tambah Biaya Bulanan')
                            ->dehydrated(),
                    ])->columnSpanFull(),

                Section::make('Data Setelah Perubahan')
                    ->columns(4)
                    ->schema([
                        TextInput::make('id_pelanggan_baru')
                            ->label('ID Pelanggan')
                            ->placeholder('Contoh: SUB481')
                            ->disabled()
                            ->dehydrated(),

                        TextInput::make('nama_pelanggan_baru')
                            ->label('Nama Pelanggan')
                            ->placeholder('Contoh: Laju Network')
                            ->disabled()
                            ->dehydrated(),

                        TextInput::make('alamat_pelanggan_baru')
                            ->label('Alamat Pelanggan')
                            ->placeholder('Alamat pelanggan akan terisi otomatis')
                            ->disabled()
                            ->dehydrated(),

                        TextInput::make('pic_baru')
                            ->label('PIC Terkait')
                            ->placeholder('PIC akan terisi otomatis')
                            ->disabled()
                            ->dehydrated(),

                        TextInput::make('handphone_baru')
                            ->label('Handphone')
                            ->placeholder('Contoh: 085229919268')
                            ->disabled()
                            ->dehydrated(),

                        TextInput::make('npwp_baru')
                            ->label('NPWP')
                            ->placeholder('Contoh: 12.345.678.9-012.345')
                            // ->disabled()
                            ->dehydrated(),

                        TextInput::make('alamat_instalasi_baru')
                            ->label('Alamat Instalasi')
                            ->placeholder('Alamat instalasi (jika berbeda)')
                            // ->disabled()
                            ->dehydrated(),

                        TextInput::make('jabatan_baru')
                            ->label('Jabatan')
                            ->required()
                            ->placeholder('Contoh: Pemilik / Direktur')
                            // ->disabled()
                            ->dehydrated(),

                        TextInput::make('telp_kantor_baru')
                            ->label('Telepon Kantor')
                            ->placeholder('Nomor telepon kantor (jika ada)')
                            // ->disabled()
                            ->dehydrated(),

                        TextInput::make('ext_baru')
                            ->label('Ext')
                            ->placeholder('Contoh: 123')
                            // ->disabled()
                            ->dehydrated(),

                        TextInput::make('email_baru')
                            ->label('Email')
                            ->placeholder('Contoh: info@pelanggan.id')
                            // ->disabled()
                            ->dehydrated(),

                        TextInput::make('media_baru')
                            ->label('Media')
                            ->placeholder('Contoh: FO')
                            // ->disabled()
                            ->required()
                            ->dehydrated(),

                        Repeater::make('layanan_baru')
                            ->label('Jenis Layanan')
                            ->schema([
                                TextInput::make('item')
                                    ->label('')
                                    ->placeholder('Contoh: MIX')
                                    ->required(),
                            ])
                            ->columnSpan(2)
                            ->defaultItems(1)
                            ->addActionLabel('Tambah Layanan')
                            ->dehydrated(),


                        Repeater::make('kecepatan_baru')
                            ->label('Kecepatan')
                            ->schema([
                                TextInput::make('item')
                                    ->label('')
                                    ->placeholder('Contoh: 5000')
                                    ->required()
                                    ->prefix('Mbps')
                                    ->live(onBlur: true)
                                    ->afterStateUpdated(function (callable $set, $state) {
                                        $numeric = preg_replace('/\D/', '', (string) $state);
                                        $set('item', $numeric === '' ? '' : $numeric);
                                    })
                                    ->dehydrateStateUsing(fn($state) => preg_replace('/\D/', '', (string) $state)),
                            ])
                            ->columnSpan(2)
                            ->defaultItems(1)
                            ->addActionLabel('Tambah Kecepatan')
                            ->dehydrated(),

                        Repeater::make('biaya_instalasi_baru')
                            ->label('Biaya Instalasi Baru')
                            ->schema([
                                TextInput::make('item')
                                    ->label('')
                                    ->placeholder('Contoh: 500000')
                                    ->prefix('Rp')
                                    ->live(onBlur: true)
                                    ->formatStateUsing(fn($state) => $state === null || $state === '' ? '' : number_format((int) preg_replace('/\D/', '', (string) $state), 0, ',', '.'))
                                    ->afterStateUpdated(function (callable $set, $state) {
                                        $numeric = preg_replace('/\D/', '', (string) $state);
                                        $formatted = $numeric === '' ? '' : number_format((int) $numeric, 0, ',', '.');
                                        $set('item', $formatted);
                                    })
                                    ->dehydrateStateUsing(fn($state) => preg_replace('/\D/', '', (string) $state)),
                            ])
                            ->columnSpan(2)
                            ->defaultItems(1)
                            ->addActionLabel('Tambah Biaya Instalasi')
                            ->dehydrated(),

                        Repeater::make('biaya_bulanan_baru')
                            ->label('Biaya Bulanan Baru')
                            ->schema([
                                TextInput::make('item')
                                    ->label('')
                                    ->placeholder('Contoh: 300000')
                                    ->required()
                                    ->prefix('Rp')
                                    ->live(onBlur: true)
                                    ->formatStateUsing(fn($state) => $state === null || $state === '' ? '' : number_format((int) preg_replace('/\D/', '', (string) $state), 0, ',', '.'))
                                    ->afterStateUpdated(function (callable $set, $state) {
                                        $numeric = preg_replace('/\D/', '', (string) $state);
                                        $formatted = $numeric === '' ? '' : number_format((int) $numeric, 0, ',', '.');
                                        $set('item', $formatted);
                                    })
                                    ->dehydrateStateUsing(fn($state) => preg_replace('/\D/', '', (string) $state)),
                            ])
                            ->columnSpan(2)
                            ->defaultItems(1)
                            ->addActionLabel('Tambah Biaya Bulanan')
                            ->dehydrated(),
                    ])->columnSpanFull(),

                Section::make('Lampiran & Status')
                    ->columns(4)
                    ->schema([
                        FileUpload::make('attachments')
                            ->label('Lampiran')
                            ->directory('perubahan-data-pelanggan')
                            ->disk('public')
                            ->multiple(),

                        TextInput::make('catatan_lain')
                            ->label('Catatan')
                            ->placeholder('Catatan tambahan atau instruksi khusus')
                            // ->disabled()
                            ->dehydrated(),

                        DatePicker::make('tanggal_efektif')
                            ->label('Tanggal Efektif')
                            // ->disabled()
                            ->required()
                            ->dehydrated(),

                        Hidden::make('created_by')
                            ->default(fn () => Auth::id())
                            ->dehydrated(),

                        Select::make('status')
                            ->label('Status Perubahan Data')
                            ->placeholder('Pilih status...')
                            ->options([
                                'pending'   => 'Pending / Menunggu Diproses',
                                'progress'  => 'Sedang Diproses (Provisioning)',
                                'selesai'   => 'Selesai / Sudah Aktif',
                                'batal'     => 'Dibatalkan',
                            ])
                            ->native(false)
                            ->required(),
                    ])->columnSpanFull(),
            ]);
    }
}
