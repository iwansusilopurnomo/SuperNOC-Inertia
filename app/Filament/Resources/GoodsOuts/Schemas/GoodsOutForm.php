<?php

namespace App\Filament\Resources\GoodsOuts\Schemas;

use App\Filament\Pages\DaftarReseller;
use App\Models\GoodsIn;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Hidden;
use Filament\Forms\Components\Radio;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\ToggleButtons;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Components\Utilities\Set;
use Filament\Schemas\Schema;

class GoodsOutForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make('Request Goods Out')
                ->description('Form Permohonan Goods Out di Data Center GMDP')
                ->icon('heroicon-o-arrow-uturn-up')
                ->schema([
                    Radio::make('input_mode')
                        ->label('Metode Input')
                        ->options([
                            'manual'   => 'Input Manual',
                            'goods_in' => 'Ambil dari Goods In',
                        ])
                        ->default('manual')
                        ->inline()
                        ->live()
                        ->dehydrated(false)
                        ->afterStateUpdated(function (Set $set, $state) {
                            if ($state === 'manual') {
                                $set('selected_customer', null);
                                $set('goods_in_id', null);
                                $set('nama_pelanggan', null);
                            }
                        })
                        ->columnSpanFull(),

                    Select::make('selected_customer')
                        ->label('Pilih Pelanggan dari Goods In')
                        ->placeholder('Pilih nama pelanggan...')
                        ->options(function () {
                            return GoodsIn::select('nama_pelanggan')
                                ->distinct()
                                ->pluck('nama_pelanggan', 'nama_pelanggan');
                        })
                        ->searchable()
                        ->live()
                        ->dehydrated(false)
                        ->visible(fn (Get $get) => $get('input_mode') === 'goods_in')
                        ->afterStateUpdated(function (Set $set) {
                            $set('goods_in_id', null);
                            $set('nama_pelanggan', null);
                        })
                        ->columnSpan(1),

                    Select::make('goods_in_id')
                        ->label('Pilih Perangkat')
                        ->placeholder('Pilih perangkat...')
                        ->options(function (Get $get) {
                            $customer = $get('selected_customer');
                            if (!$customer) return [];
                            return GoodsIn::where('nama_pelanggan', $customer)
                                ->get()
                                ->mapWithKeys(function ($item) {
                                    return [$item->id => $item->jenis_perangkat . ' ' . $item->tipe_perangkat . ' (SN: ' . $item->sn_perangkat . ')'];
                                });
                        })
                        ->searchable()
                        ->live()
                        ->dehydrated(false)
                        ->visible(fn (Get $get) => $get('input_mode') === 'goods_in' && $get('selected_customer'))
                        ->afterStateUpdated(function ($state, Set $set) {
                            if ($state) {
                                $goodsIn = GoodsIn::find($state);
                                if ($goodsIn) {
                                    $set('nama_pelanggan', $goodsIn->nama_pelanggan);
                                    $set('vendor_perangkat', $goodsIn->vendor_perangkat);
                                    $set('jenis_perangkat', $goodsIn->jenis_perangkat);
                                    $set('tipe_perangkat', $goodsIn->tipe_perangkat);
                                    $set('sn_perangkat', $goodsIn->sn_perangkat);
                                    $set('dc_perangkat', $goodsIn->dc_perangkat);
                                    $set('rack_perangkat', $goodsIn->rack_perangkat);
                                    $set('sfp_perangkat', $goodsIn->sfp_perangkat);
                                    $set('pc_perangkat', $goodsIn->pc_perangkat);
                                    $set('owner_perangkat', $goodsIn->owner_perangkat);
                                    $set('deskripsi_perangkat', $goodsIn->deskripsi_perangkat);
                                }
                            }
                        })
                        ->columnSpan(2),

                    // Hidden field pembawa nilai nama_pelanggan saat mode goods_in
                    Hidden::make('nama_pelanggan')
                        ->visible(fn (Get $get) => $get('input_mode') === 'goods_in'),

                    // Select nama_pelanggan saat mode manual
                    Select::make('nama_pelanggan')
                        ->label('Nama Pelanggan')
                        ->placeholder('Pilih reseller...')
                        ->required()
                        ->searchable()
                        ->getSearchResultsUsing(function (string $search): array {
                            return DaftarReseller::getResellerData()
                                ->filter(fn ($item) =>
                                    str_contains(strtolower((string)($item['full_name'] ?? '')), strtolower($search)) ||
                                    str_contains(strtolower((string)($item['name'] ?? '')), strtolower($search))
                                )
                                ->pluck('full_name', 'full_name')
                                ->toArray();
                        })
                        ->getOptionLabelUsing(fn ($value): ?string => $value)
                        ->createOptionForm([
                            TextInput::make('nama_pelanggan')
                                ->label('Nama Pelanggan Baru')
                                ->required(),
                        ])
                        ->createOptionUsing(function (array $data): string {
                            return $data['nama_pelanggan'];
                        })
                        ->hidden(fn (Get $get) => $get('input_mode') === 'goods_in'),

                    TextInput::make('vendor_perangkat')
                        ->label('Vendor Perangkat')
                        ->placeholder('Masukkan nama vendor perangkat')
                        ->required()
                        ->disabled(fn (Get $get) => $get('input_mode') === 'goods_in')
                        ->dehydrated(true),

                    Select::make('jenis_perangkat')
                        ->label('Jenis Perangkat')
                        ->placeholder('Pilih salah satu opsi')
                        ->options([
                            'Router' => 'Router',
                            'Switch' => 'Switch',
                            'Server' => 'Server',
                        ])
                        ->native(false)
                        ->required()
                        ->disabled(fn (Get $get) => $get('input_mode') === 'goods_in')
                        ->dehydrated(true),

                    TextInput::make('tipe_perangkat')
                        ->label('Tipe Perangkat')
                        ->placeholder('Masukkan tipe atau model perangkat')
                        ->required()
                        ->disabled(fn (Get $get) => $get('input_mode') === 'goods_in')
                        ->dehydrated(true),

                    TextInput::make('sn_perangkat')
                        ->label('Serial Number')
                        ->placeholder('Masukkan serial number perangkat')
                        ->required()
                        ->disabled(fn (Get $get) => $get('input_mode') === 'goods_in')
                        ->dehydrated(true),

                    DatePicker::make('tanggal_perangkat')
                        ->label('Tanggal Perangkat')
                        ->placeholder('Pilih tanggal perangkat keluar')
                        ->displayFormat('d/m/Y')
                        ->native(false)
                        ->required(),

                    ToggleButtons::make('dc_perangkat')
                        ->label('Data Center')
                        ->inline()
                        ->grouped()
                        ->options([
                            'IDC-3D'      => 'IDC-3D',
                            'Cyber APJII' => 'Cyber APJII',
                            'Equinix'     => 'Equinix',
                        ])
                        ->live()
                        ->disabled(fn (Get $get) => $get('input_mode') === 'goods_in')
                        ->dehydrated(true)
                        ->afterStateUpdated(fn (Set $set) => $set('rack_perangkat', [])),

                    Select::make('rack_perangkat')
                        ->label('Nama Rack')
                        ->native(false)
                        ->multiple()
                        ->options(fn (Get $get) => match ($get('dc_perangkat')) {
                            'IDC-3D' => [
                                'AU-126'          => 'AU-126',
                                'AU-7167'         => 'AU-7167',
                                'AU-7168'         => 'AU-7168',
                                'SP-7153'         => 'SP-7153',
                                'SU-7350'         => 'SU-7350',
                                'SU-7351'         => 'SU-7351',
                                'SU-7352'         => 'SU-7352',
                                'SP-7145'         => 'SP-7145',
                                'WI-142'          => 'WI-142',
                                'WI-105'          => 'WI-105',
                                'MMR GMDP IDC3D'  => 'MMR GMDP IDC3D',
                                'MMR GMDP IDC#7'  => 'MMR GMDP IDC#7',
                                'MMR GMIS IDC3D'  => 'MMR GMIS IDC3D',
                                'MMR GMIS IDC#7'  => 'MMR GMIS IDC#7',
                            ],
                            'Cyber APJII' => [
                                'Rack E7'         => 'Rack E7',
                                'Rack C3'         => 'Rack C3',
                                'Rack Datakom L2' => 'Rack Datakom L2',
                            ],
                            'Equinix' => [
                                'SG1' => 'SG1',
                                'SG3' => 'SG3',
                            ],
                            default => [],
                        })
                        ->required()
                        ->disabled(fn (Get $get) => $get('input_mode') === 'goods_in')
                        ->dehydrated(true),

                    Select::make('sfp_perangkat')
                        ->label('Kepemilikan SFP')
                        ->options(['Pelanggan' => 'Pelanggan', 'GMDP' => 'GMDP'])
                        ->required()
                        ->native(false)
                        ->disabled(fn (Get $get) => $get('input_mode') === 'goods_in')
                        ->dehydrated(true),

                    Select::make('pc_perangkat')
                        ->label('Kepemilikan Patch Core')
                        ->options(['Pelanggan' => 'Pelanggan', 'GMDP' => 'GMDP'])
                        ->required()
                        ->native(false)
                        ->disabled(fn (Get $get) => $get('input_mode') === 'goods_in')
                        ->dehydrated(true),

                    Select::make('owner_perangkat')
                        ->label('Kepemilikan Perangkat')
                        ->options(['Pelanggan' => 'Pelanggan', 'GMDP' => 'GMDP'])
                        ->required()
                        ->native(false)
                        ->disabled(fn (Get $get) => $get('input_mode') === 'goods_in')
                        ->dehydrated(true),

                    Select::make('status_perangkat')
                        ->label('Status Perangkat')
                        ->options(['Pending' => 'Pending', 'Disetujui' => 'Disetujui', 'Selesai' => 'Selesai'])
                        ->required()
                        ->native(false),

                    Textarea::make('deskripsi_perangkat')
                        ->label('Deskripsi Perangkat')
                        ->columnSpanFull()
                        ->disabled(fn (Get $get) => $get('input_mode') === 'goods_in')
                        ->dehydrated(true),

                ])->columns(3)->columnSpanFull(),
            ]);
    }
}