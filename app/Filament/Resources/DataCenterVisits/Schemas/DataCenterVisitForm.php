<?php

namespace App\Filament\Resources\DataCenterVisits\Schemas;

use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\ToggleButtons;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;

class DataCenterVisitForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make('Data Center Visit')
                    ->description('Formulir kunjungan ke data center.')
                    ->icon('heroicon-o-building-office')
                    ->columns(3)
                    ->columnSpanFull()
                    ->schema([
                        Select::make('type')
                            ->label('Tipe Kunjungan')
                            ->options([
                                'internal' => 'Internal',
                                'external' => 'External',
                            ])
                            ->default('internal')
                            ->native(false)
                            ->required()
                            ->live(),
                        TextInput::make('nama_perusahaan')
                            ->label('Nama Perusahaan')
                            ->placeholder('Masukkan nama perusahaan')
                            ->default(fn ($get) => $get('type') === 'internal' ? 'PT Global Media Data Prima' : null)
                            ->disabled(fn ($get) => $get('type') === 'internal')
                            ->dehydrated()
                            ->hidden(fn ($get) => $get('type') === 'internal'),
                        Select::make('tujuan_kunjungan')
                            ->label('Tujuan Kunjungan')
                            ->required()
                            ->native(false)
                            ->options([
                                'install' => 'Install Perangkat',
                                'cabut' => 'Cabut Perangkat',
                                'troubleshoot' => 'Troubleshooting',
                                'audit' => 'Audit Rack',
                                'lainnya' => 'Lainnya',
                            ]),
                        DatePicker::make('tanggal_kunjungan')
                            ->label('Tanggal Kunjungan')
                            ->required(),
                        ToggleButtons::make('lokasi_datacenter')
                            ->label('Data Center')
                            ->inline()
                            ->grouped()
                            ->options([
                                'IDC-3D' => 'IDC-3D',
                                'Cyber APJII' => 'Cyber APJII',
                                'Equinix' => 'Equinix',
                            ])
                            ->live()
                            ->afterStateUpdated(fn ($set) => $set('nama_rack', [])),
                        Select::make('nama_rack')
                            ->label('Nama Rack')
                            ->native(false)
                            ->multiple()
                            ->options(fn (callable $get) => match ($get('lokasi_datacenter')) {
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
                        Repeater::make('pic_internal')
                            ->label('PIC Internal')
                            ->schema([
                                TextInput::make('name')
                                    ->label('Nama PIC')
                                    ->placeholder('Nama PIC internal')
                                    ->required()
                                    ->hiddenLabel(),
                            ])
                            ->defaultItems(2)
                            ->grid(2)
                            ->columnSpanFull()
                            ->addActionLabel('Tambahkan PIC')
                            ->minItems(1)
                            ->validationMessages([
                                'min' => 'PIC Internal minimal harus 1 orang.',
                            ]),
                        Repeater::make('pic_external')
                            ->label('PIC External')
                            ->schema([
                                TextInput::make('name')
                                    ->label('Nama PIC')
                                    ->placeholder('Nama PIC external')
                                    ->required()
                                    ->hiddenLabel(),
                            ])
                            ->grid(2)
                            ->columnSpanFull()
                            ->addActionLabel('Tambahkan PIC External')
                            ->minItems(1)
                            ->validationMessages([
                                'min' => 'PIC External minimal harus 1 orang.',
                            ])
                            ->hidden(fn ($get) => $get('type') === 'internal'),
                        FileUpload::make('upload_ktp')
                            ->label('KTP / ID Card')
                            ->image()
                            ->multiple()
                            ->directory('datacenter-visits/ktp')
                            ->maxSize(10240)
                            ->hidden(fn ($get) => $get('type') === 'internal')
                            ->columnSpanFull(),
                        TextInput::make('catatan_kunjungan')
                            ->label('Catatan Kunjungan')
                            ->placeholder('Masukkan catatan kunjungan...'),
                    ]),
            ]);
    }
}
