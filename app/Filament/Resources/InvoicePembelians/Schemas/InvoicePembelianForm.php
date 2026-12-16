<?php

namespace App\Filament\Resources\InvoicePembelians\Schemas;

use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\Radio;
use Filament\Schemas\Components\Section;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Schema;
use Filament\Schemas\Components\Utilities\Set;
use Filament\Schemas\Components\Utilities\Get;
use App\Filament\Pages\DaftarReseller;

class InvoicePembelianForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make('Informasi Pelanggan')
                    ->schema([
                        Select::make('nama_pelanggan')
                            ->label('Nama Pelanggan')
                            ->placeholder('Pilih reseller...')
                            ->required()
                            ->searchable()
                            ->reactive()
                            ->getSearchResultsUsing(function (string $search): array {
                                return DaftarReseller::getResellerData()
                                    ->filter(fn ($item) =>
                                        str_contains(strtolower((string) ($item['full_name'] ?? '')), strtolower($search)) ||
                                        str_contains(strtolower((string) ($item['name'] ?? '')), strtolower($search))
                                    )
                                    ->pluck('full_name', 'full_name')
                                    ->toArray();
                            })
                            ->getOptionLabelUsing(fn ($value): ?string => $value)
                            ->afterStateUpdated(function (callable $set, $state) {
                                if (! $state) {
                                    $set('alamat_pelanggan', null);
                                    $set('npwp_pelanggan', null);
                                    return;
                                }

                                $reseller = DaftarReseller::getResellerData()
                                    ->first(fn ($r) =>
                                        trim((string) ($r['full_name'] ?? '')) === trim((string) $state) ||
                                        trim((string) ($r['name'] ?? '')) === trim((string) $state)
                                    );

                                $set('alamat_pelanggan', $reseller['address'] ?? null);
                                $set('npwp_pelanggan', $reseller['npwp'] ?? null);
                            })
                            ->createOptionForm([
                                \Filament\Forms\Components\TextInput::make('name')
                                    ->label('Nama Pelanggan Baru')
                                    ->required(),
                            ])
                            ->createOptionUsing(function (array $data): string {
                                return $data['name'];
                            }),

                        TextInput::make('alamat_pelanggan')
                            ->label('Alamat Pelanggan')
                            ->required()
                            ->maxLength(500)
                            ->placeholder('Masukkan Alamat Pelanggan'),

                        TextInput::make('npwp_pelanggan')
                            ->label('NPWP Pelanggan')
                            ->maxLength(50)
                            ->placeholder('Masukkan NPWP Pelanggan'),

                        TextInput::make('keterangan_pembelian')
                            ->label('Keterangan Pembelian')
                            ->placeholder('Masukkan Keterangan'),

                        DatePicker::make('tanggal_pembelian')
                            ->label('Tanggal Pembelian')
                            ->required()
                            ->native(false)
                            ->default(now()),

                        DatePicker::make('tempo_pembelian')
                            ->label('Tanggal Jatuh Tempo Pembelian')
                            ->required()
                            ->native(false)
                            ->default(now()),

                        Radio::make('status_pembayaran')
                            ->label('Status Pembayaran')
                            ->options([
                                'UNPAID' => 'Belum Lunas',
                                'PAID' => 'Sudah Lunas',
                            ])
                            ->default('UNPAID')
                            ->inline()
                            ->required(),
                    ])
                    ->columns(2)->columnSpanFull(),

                Section::make('Item Pembelian')
                    ->schema([
                        Repeater::make('items')
                            ->label('Daftar Item')
                            ->schema([
                                TextInput::make('item_pembelian')
                                    ->label('Nama Item')
                                    ->placeholder('Masukkan Nama Item')
                                    ->required()
                                    ->columnSpanFull(),

                                TextInput::make('unit_pembelian')
                                    ->label('Unit')
                                    ->placeholder('Pcs, Unit, Meter'),
                                    // ->required(),

                                TextInput::make('jumlah_pembelian')
                                    ->label('Jumlah')
                                    ->numeric()
                                    ->placeholder('Jumlah Pembelian')
                                    // ->required()
                                    ->live(onBlur: true)
                                    ->afterStateUpdated(function (Set $set, Get $get) {
                                        $qty = (float) ($get('jumlah_pembelian') ?? 0);
                                        $price = (float) preg_replace('/\D/', '', (string) ($get('satuan_pembelian') ?? ''));
                                        $set('harga_pembelian', number_format(round($qty * $price), 0, ',', '.'));

                                        $pakaiPpn = ($get('../../pakai_ppn') ?? '0') === '1';
                                        $items = $get('../../items') ?? [];
                                        $subtotal = 0;
                                        foreach ($items as $item) {
                                            $q = (float) ($item['jumlah_pembelian'] ?? 0);
                                            $p = (float) preg_replace('/\D/', '', (string) ($item['satuan_pembelian'] ?? 0));
                                            $subtotal += $q * $p;
                                        }
                                        $ppn = $pakaiPpn ? $subtotal * 0.11 : 0;
                                        $set('../../total_pembelian', number_format(round($subtotal), 0, ',', '.'));
                                        $set('../../ppn_pembelian', number_format(round($ppn), 0, ',', '.'));
                                        $set('../../harga_pembelian', number_format(round($subtotal + $ppn), 0, ',', '.'));
                                    }),

                                TextInput::make('satuan_pembelian')
                                    ->label('Harga Satuan')
                                    ->prefix('Rp')
                                    ->required()
                                    ->live(onBlur: true)
                                    ->afterStateUpdated(function (Set $set, Get $get, $state) {
                                        $numeric = preg_replace('/\D/', '', (string) $state);
                                        $formatted = $numeric === '' ? '' : number_format((int) $numeric, 0, ',', '.');
                                        $set('satuan_pembelian', $formatted);

                                        $qty = (float) ($get('jumlah_pembelian') ?? 0);
                                        $price = (float) $numeric;
                                        $set('harga_pembelian', number_format(round($qty * $price), 0, ',', '.'));

                                        $pakaiPpn = ($get('../../pakai_ppn') ?? '0') === '1';
                                        $items = $get('../../items') ?? [];
                                        $subtotal = 0;
                                        foreach ($items as $item) {
                                            $q = (float) ($item['jumlah_pembelian'] ?? 0);
                                            $p = (float) preg_replace('/\D/', '', (string) ($item['satuan_pembelian'] ?? 0));
                                            $subtotal += $q * $p;
                                        }
                                        $ppn = $pakaiPpn ? $subtotal * 0.11 : 0;
                                        $set('../../total_pembelian', number_format(round($subtotal), 0, ',', '.'));
                                        $set('../../ppn_pembelian', number_format(round($ppn), 0, ',', '.'));
                                        $set('../../harga_pembelian', number_format(round($subtotal + $ppn), 0, ',', '.'));
                                    })
                                    ->dehydrateStateUsing(fn ($state) => (int) preg_replace('/\D/', '', (string) $state)),

                                TextInput::make('harga_pembelian')
                                    ->label('Harga Total')
                                    ->prefix('Rp')
                                    ->disabled()
                                    ->dehydrated()
                                    ->formatStateUsing(fn ($state) => $state ? number_format((float) preg_replace('/\D/', '', (string) $state), 0, ',', '.') : '')
                                    ->dehydrateStateUsing(fn ($state) => (int) preg_replace('/\D/', '', (string) $state)),
                            ])
                            ->columns(4)
                            ->live()
                            ->afterStateUpdated(function (Set $set, Get $get) {
                                self::calculateTotals($set, $get);
                            }),
                    ]),

                Section::make('Total Pembelian')
                    ->schema([
                        Radio::make('pakai_ppn')
                            ->label('PPN')
                            ->options([
                                '1' => 'Dengan PPN 11%',
                                '0' => 'Tanpa PPN',
                            ])
                            ->default('0')
                            ->inline()
                            ->live()
                            ->afterStateUpdated(function (Set $set, Get $get) {
                                self::calculateTotals($set, $get);
                            })
                            ->columnSpanFull(),

                        TextInput::make('total_pembelian')
                            ->label('Total')
                            ->prefix('Rp')
                            ->disabled()
                            ->dehydrated()
                            ->formatStateUsing(fn ($state) => $state ? number_format((float) preg_replace('/\D/', '', (string) $state), 0, ',', '.') : '')
                            ->dehydrateStateUsing(fn ($state) => (int) preg_replace('/\D/', '', (string) $state)),

                        TextInput::make('ppn_pembelian')
    ->label('PPN (11%)')
    ->prefix('Rp')
    ->disabled()
    ->dehydrated()
    ->formatStateUsing(fn ($state) => $state ? number_format((float) preg_replace('/\D/', '', (string) $state), 0, ',', '.') : '')
    ->dehydrateStateUsing(fn ($state) => (int) preg_replace('/\D/', '', (string) $state)),

                        TextInput::make('harga_pembelian')
                            ->label('Total Tagihan')
                            ->prefix('Rp')
                            ->disabled()
                            ->dehydrated()
                            ->formatStateUsing(fn ($state) => $state ? number_format((float) preg_replace('/\D/', '', (string) $state), 0, ',', '.') : '')
                            ->dehydrateStateUsing(fn ($state) => (int) preg_replace('/\D/', '', (string) $state)),
                    ])
                    ->columns(3),
            ]);
    }

    private static function calculateTotals(Set $set, Get $get): void
    {
        $items = $get('items') ?? [];
        $subtotal = 0;

        foreach ($items as $index => $item) {
            $qty = (float) ($item['jumlah_pembelian'] ?? 0);
            $price = (float) preg_replace('/\D/', '', (string) ($item['satuan_pembelian'] ?? 0));
            $subtotItem = $qty * $price;

            $set('items.' . $index . '.harga_pembelian', number_format(round($subtotItem), 0, ',', '.'));
            $subtotal += $subtotItem;
        }

        $pakaiPpn = (string) ($get('pakai_ppn') ?? '0') === '1';
        $ppn = $pakaiPpn ? $subtotal * 0.11 : 0;
        $total = $subtotal + $ppn;

        $set('total_pembelian', number_format(round($subtotal), 0, ',', '.'));
        $set('ppn_pembelian', number_format(round($ppn), 0, ',', '.'));
        $set('harga_pembelian', number_format(round($total), 0, ',', '.'));
    }
}