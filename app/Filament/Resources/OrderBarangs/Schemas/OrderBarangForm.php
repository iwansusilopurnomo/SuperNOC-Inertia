<?php

namespace App\Filament\Resources\OrderBarangs\Schemas;

use App\Models\OrderBarang;
use Carbon\Carbon;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Textarea;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Components\Utilities\Set;
use Saade\FilamentAutograph\Forms\Components\SignaturePad;

class OrderBarangForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make('Informasi Formulir Permintaan Barang')
                    ->description('Data pembuat dan tanggal pengajuan permintaan barang PT. GLOBAL MEDIA DATA PRIMA')
                    ->icon('heroicon-o-document-text')
                    ->schema([
                        TextInput::make('nomor_surat')
                            ->label('Nomor Surat / Form (Opsional)')
                            ->placeholder('Contoh: 001/PB-GMDP/XI/2026')
                            ->default(fn () => sprintf('%03d/PB-GMDP/%s/%d', (OrderBarang::max('id') ?? 0) + 1, Carbon::now()->format('m'), Carbon::now()->year)),

                        DatePicker::make('tanggal')
                            ->label('Tanggal Permintaan')
                            ->default(now())
                            ->native(false)
                            ->required(),

                        TextInput::make('nama_pembuat')
                            ->label('Pembuat / Penanggung Jawab')
                            ->required()
                            ->default(fn () => auth()->check() ? auth()->user()->name : '')
                            ->placeholder('Contoh: Wahyu / Tim Teknisi'),

                        Select::make('departemen')
                            ->label('Departemen')
                            ->options([
                                'Teknisi' => 'Teknisi',
                                'NOC'     => 'NOC',
                                'Admin'   => 'Admin',
                            ])
                            ->default('Teknisi')
                            ->required()
                            ->live(),

                        Select::make('lokasi')
                            ->label('Lokasi')
                            ->options([
                                'Tangerang'         => 'Tangerang',
                                'Kebumen'           => 'Kebumen',
                                'Karanganyar/Palur' => 'Karanganyar/Palur',
                            ])
                            ->default('Tangerang')
                            ->required()
                            ->live()
                            ->helperText(function (Get $get) {
                                $dep = $get('departemen');
                                $lok = $get('lokasi');
                                $approvers = OrderBarang::getApproversFor($dep, $lok);
                                $texts = [];
                                foreach ($approvers as $a) {
                                    $texts[] = "{$a['role']} ({$a['nomor']})";
                                }
                                $req = count($approvers) > 1 ? ' (Wajib Disetujui Semua ' . count($approvers) . ' PIC)' : '';
                                return 'Tujuan Approval WA: ' . implode(' & ', $texts) . $req;
                            }),

                        TextInput::make('catatan')
                            ->label('Catatan Tambahan (Opsional)')
                            ->placeholder('Catatan atau keperluan khusus pengadaan...')
                            ->columnSpanFull(),
                    ])
                    ->columns(2)
                    ->columnSpanFull(),

                Section::make('Daftar Barang yang Diminta')
                    ->description('Rincian nama barang, jumlah, satuan, harga satuan, dan keterangan project')
                    ->icon('heroicon-o-shopping-bag')
                    ->schema([
                        Repeater::make('items')
                            ->label('Item Barang')
                            ->schema([
                                TextInput::make('nama_barang')
                                    ->label('Nama / Jenis Barang')
                                    ->placeholder('Contoh: CCR2004-16G-2S+')
                                    ->required()
                                    ->columnSpan(4),

                                TextInput::make('jumlah')
                                    ->label('Jumlah')
                                    ->numeric()
                                    ->default(1)
                                    ->required()
                                    ->live(onBlur: true)
                                    ->afterStateUpdated(function (Set $set, Get $get) {
                                        self::updateRowAndGrandTotal($set, $get);
                                    })
                                    ->columnSpan(2),

                                TextInput::make('satuan')
                                    ->label('Satuan')
                                    ->default('pcs')
                                    ->placeholder('pcs, unit, roll, meter')
                                    ->required()
                                    ->columnSpan(2),

                                TextInput::make('harga_satuan')
                                    ->label('Harga Satuan')
                                    ->prefix('Rp')
                                    ->required()
                                    ->live(onBlur: true)
                                    ->afterStateUpdated(function (Set $set, Get $get, $state) {
                                        $numeric = preg_replace('/\D/', '', (string) $state);
                                        $formatted = $numeric === '' ? '' : number_format((int) $numeric, 0, ',', '.');
                                        $set('harga_satuan', $formatted);
                                        self::updateRowAndGrandTotal($set, $get);
                                    })
                                    ->formatStateUsing(fn ($state) => $state ? number_format((float) preg_replace('/\D/', '', (string) $state), 0, ',', '.') : '')
                                    ->dehydrateStateUsing(fn ($state) => (int) preg_replace('/\D/', '', (string) $state))
                                    ->columnSpan(2),

                                TextInput::make('total')
                                    ->label('Total')
                                    ->prefix('Rp')
                                    ->disabled()
                                    ->dehydrated()
                                    ->formatStateUsing(fn ($state) => $state ? number_format((float) preg_replace('/\D/', '', (string) $state), 0, ',', '.') : '')
                                    ->dehydrateStateUsing(fn ($state) => (int) preg_replace('/\D/', '', (string) $state))
                                    ->columnSpan(2),

                                TextInput::make('keterangan')
                                    ->label('Keterangan / Pekerjaan Project')
                                    ->placeholder('Contoh: Project Budi Utomo / Upgrade Pop')
                                    ->columnSpanFull(),
                            ])
                            ->columns(12)
                            ->defaultItems(1)
                            ->addActionLabel('Tambah Barang Lain')
                            ->live()
                            ->afterStateUpdated(function (Set $set, Get $get) {
                                self::calculateGrandTotal($set, $get);
                            }),
                    ])
                    ->columnSpanFull(),

                Section::make('Total & Tanda Tangan Digital')
                    ->description('Grand total keseluruhan dan pembubuhan tanda tangan manual digital')
                    ->icon('heroicon-o-pencil-square')
                    ->schema([
                        TextInput::make('grand_total')
                            ->label('Grand Total Permintaan')
                            ->prefix('Rp')
                            ->disabled()
                            ->dehydrated()
                            ->formatStateUsing(fn ($state) => $state ? number_format((float) preg_replace('/\D/', '', (string) $state), 0, ',', '.') : '0')
                            ->dehydrateStateUsing(fn ($state) => (int) preg_replace('/\D/', '', (string) $state))
                            ->columnSpanFull(),

                        SignaturePad::make('tanda_tangan')
                            ->label('Tanda Tangan Pembuat / Penanggung Jawab')
                            ->penColor('#000000')
                            ->penColorOnDark('#ffffff')
                            ->required()
                            ->columnSpanFull(),
                    ])
                    ->columns(1)
                    ->columnSpanFull(),
            ]);
    }

    protected static function updateRowAndGrandTotal(Set $set, Get $get): void
    {
        $qty = (float) ($get('jumlah') ?? 0);
        $price = (float) preg_replace('/\D/', '', (string) ($get('harga_satuan') ?? '0'));
        $subtotal = round($qty * $price);
        $set('total', number_format($subtotal, 0, ',', '.'));

        $items = $get('../../items') ?? [];
        $grandTotal = 0;
        foreach ($items as $item) {
            $q = (float) ($item['jumlah'] ?? 0);
            $p = (float) preg_replace('/\D/', '', (string) ($item['harga_satuan'] ?? 0));
            $grandTotal += ($q * $p);
        }
        $set('../../grand_total', number_format($grandTotal, 0, ',', '.'));
    }

    public static function calculateGrandTotal(Set $set, Get $get): void
    {
        $items = $get('items') ?? [];
        $grandTotal = 0;
        foreach ($items as $item) {
            $q = (float) ($item['jumlah'] ?? 0);
            $p = (float) preg_replace('/\D/', '', (string) ($item['harga_satuan'] ?? 0));
            $grandTotal += ($q * $p);
        }
        $set('grand_total', number_format($grandTotal, 0, ',', '.'));
    }
}

