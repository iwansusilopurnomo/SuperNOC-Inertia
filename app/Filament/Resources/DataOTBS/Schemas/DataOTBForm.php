<?php

namespace App\Filament\Resources\DataOTBS\Schemas;

use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\ToggleButtons;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;

class DataOTBForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make('Data OTB')
                    ->description('Form Data OTB di Data Center GMDP')
                    ->icon('heroicon-o-circle-stack')
                    ->schema([
                        ToggleButtons::make('lokasi_otb')
                            ->label('Data Center OTB')
                            ->inline()
                            ->grouped()
                            ->options([
                                'IDC-3D' => 'IDC-3D',
                                'Cyber APJII' => 'Cyber APJII',
                            ])
                            ->live()
                            ->afterStateUpdated(fn ($set) => $set('nama_rack', [])),

                        Select::make('nama_rack')
                            ->label('Nama Rack')
                            ->native(false)
                            ->multiple()
                            ->options(fn (callable $get) => match ($get('lokasi_otb')) {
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
                                default => [],
                            })
                            ->required(),

                        TextInput::make('nama_otb')
                            ->label('Nama Perangkat')
                            ->placeholder('Masukkan nama perangkat')
                            ->required(),

                        TextInput::make('kapasitas_otb')
                            ->label('Kapasitas Perangkat')
                            ->placeholder('Masukkan kapasitas port perangkat')
                            ->numeric()
                            ->required()
                            ->live(),

                        TextInput::make('terpakai_otb')
                            ->label('Port/Core Terpakai')
                            ->placeholder('Masukkan jumlah terpakai')
                            ->numeric()
                            ->required()
                            ->live(),

                        TextInput::make('sisa_otb')
                            ->label('Sisa Port/Core')
                            ->placeholder('Otomatis dihitung')
                            ->numeric()
                            ->disabled()
                            ->dehydrated(),

                        TextInput::make('kabel_otb')
                            ->label('Tipe Kabel OTB')
                            ->placeholder('Masukkan jenis kabel OTB'),

                        TextInput::make('vendor_perangkat')
                            ->label('Vendor Perangkat')
                            ->placeholder('Masukkan nama vendor perangkat'),

                        Select::make('jenis_perangkat')
                            ->label('Jenis Perangkat')
                            ->placeholder('Pilih jenis perangkat')
                            ->options([
                                'Switch' => 'Switch',
                                'OTB' => 'OTB',
                                'ODF' => 'ODF',
                                'Cassette' => 'Cassete',
                                'Patch Panel' => 'Patch Panel',
                            ])
                            ->native(false),

                        TextInput::make('tipe_perangkat')
                            ->label('Tipe Perangkat')
                            ->placeholder('Masukkan tipe atau model perangkat'),

                        TextInput::make('sn_perangkat')
                            ->label('Serial Number')
                            ->placeholder('Masukkan serial number perangkat'),

                        DatePicker::make('tanggal_perangkat')
                            ->label('Tanggal Perangkat')
                            ->placeholder('Pilih tanggal perangkat')
                            ->displayFormat('d/m/Y')
                            ->native(false),

                    ])->columns(3)->columnSpanFull(),
            ]);
    }
}
