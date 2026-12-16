<?php

namespace App\Filament\Resources\GoodsIns\Schemas;

use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\ToggleButtons;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;

class GoodsInForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make('Request Goods In')
                ->description('Form Permohonan Goods In di Data Center GMDP')
                ->icon('heroicon-o-arrow-uturn-down')
                ->schema([
                    Select::make('nama_pelanggan')
                        ->label('Nama Pelanggan')
                        ->placeholder('Pilih reseller...')
                        ->required()
                        ->searchable()
                        ->getSearchResultsUsing(function (string $search): array {
                            return \App\Filament\Pages\DaftarReseller::getResellerData()
                                ->filter(fn ($item) =>
                                    str_contains(strtolower((string)($item['full_name'] ?? '')), strtolower($search)) ||
                                    str_contains(strtolower((string)($item['name'] ?? '')), strtolower($search))
                                )
                                ->pluck('full_name', 'full_name')
                                ->toArray();
                        })
                        ->getOptionLabelUsing(fn ($value): ?string => $value)
                        ->createOptionForm([
                            \Filament\Forms\Components\TextInput::make('nama_pelanggan')
                                ->label('Nama Pelanggan Baru')
                                ->required(),
                        ])
                        ->createOptionUsing(function (array $data): string {
                            return $data['nama_pelanggan'];
                        }),

                    TextInput::make('vendor_perangkat')
                        ->label('Vendor Perangkat')
                        ->placeholder('Masukkan nama vendor perangkat')
                        ->required(),

                    Select::make('jenis_perangkat')
                        ->label('Jenis Perangkat')
                        ->placeholder('Pilih salah satu opsi')
                        ->options([
                            'Router' => 'Router',
                            'Switch' => 'Switch',
                            'Server' => 'Server',
                        ])
                        ->native(false)
                        ->required(),
    
                    TextInput::make('tipe_perangkat')
                        ->label('Tipe Perangkat')
                        ->placeholder('Masukkan tipe atau model perangkat')
                        ->required(),
    
                    TextInput::make('sn_perangkat')
                        ->label('Serial Number')
                        ->placeholder('Masukkan serial number perangkat')
                        ->required(),
    
                    DatePicker::make('tanggal_perangkat')
                        ->label('Tanggal Perangkat')
                        ->placeholder('Pilih tanggal perangkat masuk')
                        ->displayFormat('d/m/Y')
                        ->native(false)
                        ->required(),
    
                    ToggleButtons::make('dc_perangkat')
                            ->label('Data Center')
                            ->inline()
                            ->grouped()
                            ->options([
                                'IDC-3D' => 'IDC-3D',
                                'Cyber APJII' => 'Cyber APJII',
                                'Equinix' => 'Equinix',
                            ])
                            ->live()
                            ->afterStateUpdated(fn ($set) => $set('rack_perangkat', [])),
    
                    Select::make('rack_perangkat')
                            ->label('Nama Rack')
                            ->native(false)
                            ->multiple()
                            ->options(fn (callable $get) => match ($get('dc_perangkat')) {
                                'IDC-3D' => [
                                    'AU-126' => 'AU-126',
                                    'AU-7167' => 'AU-7167',
                                    'AU-7168' => 'AU-7168',
                                    'SP-7153' => 'SP-7153',
                                    'SU-7350' => 'SU-7350',
                                    'SU-7351' => 'SU-7351',
                                    'SU-7352' => 'SU-7352',
                                    'SP-7145' => 'SP-7145',
                                    'WI-142' => 'WI-142',
                                    'WI-105' => 'WI-105',
                                    'MMR GMDP IDC3D' => 'MMR GMDP IDC3D',
                                    'MMR GMDP IDC#7' => 'MMR GMDP IDC#7',
                                    'MMR GMIS IDC3D' => 'MMR GMIS IDC3D',
                                    'MMR GMIS IDC#7' => 'MMR GMIS IDC#7',
                                ],
                                'Cyber APJII' => [
                                    'Rack E7' => 'Rack E7',
                                    'Rack C3' => 'Rack C3',
                                    'Rack Datakom L2' => 'Rack Datakom L2',
                                ],
                                'Equinix' => [
                                    'SG1' => 'SG1',
                                    'SG3' => 'SG3',
                                ],
                                default => [],
                            })
                            ->required(),
    
                    Select::make('sfp_perangkat')
                        ->label('Kepemilikan SFP')
                        ->options(['Pelanggan' => 'Pelanggan', 'GMDP' => 'GMDP'])
                        ->required()->native(false),
    
                    Select::make('pc_perangkat')
                        ->label('Kepemilikan Patch Core')
                        ->options(['Pelanggan' => 'Pelanggan', 'GMDP' => 'GMDP'])
                        ->required()->native(false),
    
                    Select::make('owner_perangkat')
                        ->label('Kepemilikan Perangkat')
                        ->options(['Pelanggan' => 'Pelanggan', 'GMDP' => 'GMDP'])
                        ->required()->native(false),
    
                    Select::make('status_perangkat')
                        ->label('Status Perangkat')
                        ->options(['Pending' => 'Pending', 'Disetujui' => 'Disetujui', 'Selesai' => 'Selesai', 'Dismantle' => 'Dismantle'])
                        ->required()->native(false),
    
                    Textarea::make('deskripsi_perangkat')
                        ->label('Deskripsi Perangkat')
                        ->columnSpanFull(),
    
                ])->columns(3)->columnSpanFull(),

            ]);
    }
}
