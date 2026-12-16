<?php

namespace App\Filament\Resources\PurchaseOrders\Schemas;

use App\Models\DaftarVendor;
use Carbon\Carbon;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\Hidden;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\ToggleButtons;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Schema;

class PurchaseOrderForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make('Form Purchase Order')
                ->description('Form input purchase order pelanggan')
                ->icon('heroicon-o-shopping-cart')
                ->columns(3)
                ->columnSpanFull()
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

                    Select::make('nama_vendor')
                        ->label('Nama Vendor')
                        ->placeholder('Pilih vendor...')
                        ->required()
                        ->searchable()
                        ->options(fn () => DaftarVendor::pluck('nama_vendor', 'nama_vendor')->toArray())
                        ->live()
                        ->afterStateUpdated(function (callable $get, callable $set, ?string $state) {
                            if ($state) {
                                $vendor = DaftarVendor::where('nama_vendor', $state)->first();
                                $set('alamat_vendor', $vendor?->alamat_vendor ?? '');
                                $set('payment_vendor', $vendor?->payment_vendor ?? '');
                                $otc = $vendor?->otc_vendor ?? '';
                                if ($otc === '' || $otc === null) {
                                    $set('otc_vendor', '');
                                } else {
                                    $numericOtc = preg_replace('/\D/', '', (string) $otc);
                                    $set('otc_vendor', $numericOtc === '' ? '' : 'Rp ' . number_format((int) $numericOtc, 0, ',', '.'));
                                }
                            } else {
                                $set('alamat_vendor', '');
                                $set('payment_vendor', '');
                                $set('otc_vendor', '');
                            }
                        })
                        ->dehydrated(),

                    TextInput::make('alamat_vendor')
                        ->label('Alamat Vendor')
                        ->placeholder('Alamat akan terisi otomatis...')
                        ->required()
                        ->disabled()
                        ->dehydrated(),

                    Select::make('jenis_po')
                        ->label('Jenis Purchase Order')
                        ->options([
                            'PO Layanan Baru' => 'PO Layanan Baru',
                            'PO Upgrade' => 'PO Upgrade',
                            'PO Downgrade' => 'PO Downgrade',
                        ])
                        ->placeholder('Pilih jenis purchase order')
                        ->required()
                        ->native(false)
                        ->live()
                        ->afterStateUpdated(function (callable $set, $state) {
                            if ($state === 'PO Layanan Baru') {
                                $set('kapasitas_sebelumnya', null);
                            }
                        }),

                    TextInput::make('alamat_lastmile')
                        ->label('Alamat Lastmile Reseller')
                        ->placeholder('Masukkan alamat lastmile')
                        ->required()
                        ->dehydrated(),

                    TextInput::make('kapasitas_sebelumnya')
                        ->label('Kapasitas Sebelumnya')
                        ->placeholder('Masukkan kapasitas sebelumnya (Contoh: 100 Mbps)')
                        ->visible(fn (Get $get) => in_array($get('jenis_po'), ['PO Upgrade', 'PO Downgrade', 'Upgrade', 'Downgrade']))
                        ->required(fn (Get $get) => in_array($get('jenis_po'), ['PO Upgrade', 'PO Downgrade', 'Upgrade', 'Downgrade'])),

                    TextInput::make('kapasitas_po')
                        ->label(fn (Get $get) => in_array($get('jenis_po'), ['PO Upgrade', 'PO Downgrade', 'Upgrade', 'Downgrade']) ? 'Kapasitas Baru' : 'Kapasitas Purchase Order')
                        ->placeholder('Masukkan kapasitas (Contoh: 1 Gbps)'),

                    TextInput::make('payment_vendor')
                        ->label('Payment Vendor')
                        ->placeholder('Payment vendor akan terisi otomatis...')
                        ->disabled()
                        ->dehydrated(),
                    
                    ToggleButtons::make('rfs_mode')
                        ->label('RFS')
                        ->inline()
                        ->grouped()
                        ->live()
                        ->default('asap')
                        ->options([
                            'asap' => 'ASAP',
                            'tanggal' => 'Tanggal',
                        ])
                        ->afterStateUpdated(function (callable $set, ?string $state) {
                            if ($state === 'asap' || blank($state)) {
                                $set('rfs_po', 'ASAP');
                            } else {
                                $set('rfs_po', null);
                            }
                        }),

                    DatePicker::make('rfs_date')
                        ->label('Tanggal RFS')
                        ->visible(fn (Get $get) => $get('rfs_mode') === 'tanggal')
                        ->live()
                        ->afterStateUpdated(function (callable $set, $state) {
                            $set('rfs_po', $state ? Carbon::parse($state)->format('Y-m-d') : 'ASAP');
                        }),

                    Hidden::make('rfs_po')
                        ->default('ASAP')
                        ->dehydrated(),

                    TextInput::make('kontrak_po')
                        ->label('Kontrak Purchase Order')
                        ->placeholder('Masukkan kontrak purchase order dalam bulan')
                        ->required(),

                    TextInput::make('monthly_po')
                        ->label('Biaya Bulanan Purchase Order')
                        ->placeholder('Masukkan biaya bulanan purchase order')
                        ->required()
                        ->prefix('Rp')
                        ->live(onBlur: true)
                        ->afterStateUpdated(function (callable $set, $state) {
                            $numeric = preg_replace('/\D/', '', (string) $state);
                            $set('monthly_po', $numeric === '' ? '' : number_format((int) $numeric, 0, ',', '.'));
                        })
                        ->dehydrateStateUsing(fn ($state) => preg_replace('/\D/', '', (string) $state)),

                    TextInput::make('otc_vendor')
                        ->label('OTC Vendor')
                        ->placeholder('Masukkan biaya OTC Vendor')
                        ->required()
                        ->prefix('Rp')
                        ->live(onBlur: true)
                        ->afterStateUpdated(function (callable $set, $state) {
                            $numeric = preg_replace('/\D/', '', (string) $state);
                            $set('otc_vendor', $numeric === '' ? '' : number_format((int) $numeric, 0, ',', '.'));
                        })
                        ->dehydrateStateUsing(fn ($state) => preg_replace('/\D/', '', (string) $state)),

                    // TextInput::make('otc_vendor')
                    //     ->label('OTC Vendor')
                    //     ->placeholder('Masukkan biaya OTC Vendor')
                    //     // ->disabled()
                    //     ->prefix('Rp'),
                    //     // ->dehydrated(),

                    Select::make('status_po')
                            ->label('Status Purchase Order')
                            ->placeholder('Pilih status purchase order')
                            ->options([
                                'Sent' => 'Terkirim',
                                'Pending' => 'Menunggu',
                                'Rejected' => 'Ditolak',
                                'Completed' => 'Selesai',
                                'Canceled' => 'Dibatalkan',
                            ])
                            ->default(null)
                            ->searchable()
                            ->preload()
                            ->native(false)
                            ->placeholder('Pilih status perangkat'),

                    FileUpload::make('upload_kesanggupan')
                        ->label('Upload Surat Kesanggupan')
                        ->required()
                        ->preserveFilenames()
                        ->disk('public')
                        ->directory('purchase-orders/kesanggupan')
                        // ->acceptedFileTypes(['application/pdf'])
                        ->maxSize(10240)
                        ->placeholder('Upload surat kesanggupan'),

                    TextInput::make('keterangan')
                        ->label('Keterangan')
                        ->placeholder('Masukkan keterangan')
                ])

            ]);
    }
}
