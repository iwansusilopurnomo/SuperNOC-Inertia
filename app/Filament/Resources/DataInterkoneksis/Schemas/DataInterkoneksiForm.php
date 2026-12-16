<?php

namespace App\Filament\Resources\DataInterkoneksis\Schemas;

use App\Models\DataOTB;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Radio;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;

class DataInterkoneksiForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make('Data Interkoneksi')
                    ->description('Form Data Interkoneksi OTB')
                    ->icon('heroicon-o-arrows-right-left')
                    ->schema([
                        TextInput::make('label_interkoneksi')
                            ->label('Label Interkoneksi')
                            ->placeholder('e.g. IKN-001')
                            ->required(),

                        TextInput::make('tenant_interkoneksi')
                            ->label('Tenant / Provider')
                            ->placeholder('Nama tenant atau pelanggan')
                            ->required(),

                        TextInput::make('dest_interkoneksi')
                            ->label('Destinasi / Tujuan')
                            ->placeholder('e.g. NOC, Router Core')
                            ->required(),

                        Select::make('arah_interkoneksi')
                            ->label('Arah Interkoneksi')
                            ->options([
                                'rack' => 'Rack',
                                'otb'  => 'OTB',
                                'mmr'  => 'MMR',
                            ])
                            ->native(false)
                            ->live()
                            ->afterStateUpdated(function ($set) {
                                $set('tujuan_interkoneksi', null);
                                $set('port_otb', null);
                                $set('port_mmr', null);
                            }),

                        Select::make('tujuan_interkoneksi')
                            ->label('Perangkat Interkoneksi')
                            ->hidden(fn (callable $get) => ! $get('arah_interkoneksi'))
                            ->options(function (callable $get) {
                                $arah = $get('arah_interkoneksi');

                                $query = DataOTB::orderBy('nama_otb');

                                if ($arah === 'otb') {
                                    $query->whereIn('jenis_perangkat', ['OTB', 'ODF', 'Cassette']);
                                } elseif ($arah === 'rack') {
                                    $query->whereNotNull('nama_rack');
                                } elseif ($arah === 'mmr') {
                                    $query->where(function ($q) {
                                        $q->where('nama_rack', 'like', '%MMR%')
                                          ->orWhere('nama_otb', 'like', '%MMR%');
                                    });
                                }

                                return $query->pluck('nama_otb', 'id')->toArray();
                            })
                            ->searchable()
                            ->live()
                            ->afterStateUpdated(function ($set) {
                                $set('port_otb', null);
                                $set('port_mmr', null);
                            })
                            ->required(),

                        Select::make('port_otb')
                            ->label('Port OTB / Cassette')
                            ->hidden(fn (callable $get) => $get('arah_interkoneksi') === 'mmr')
                            ->options(function (callable $get) {
                                $otbId = $get('tujuan_interkoneksi');
                                if (! $otbId) return [];

                                $otb = DataOTB::find($otbId);
                                if (! $otb) return [];

                                $kapasitas = (int) $otb->kapasitas_otb;
                                $terpakai  = (int) $otb->terpakai_otb;

                                $usedPorts = \App\Models\DataInterkoneksi::where('tujuan_interkoneksi', $otbId)
                                    ->whereNotNull('port_otb')
                                    ->pluck('port_otb')
                                    ->toArray();

                                $currentPort = $get('port_otb');
                                if ($currentPort && ($key = array_search($currentPort, $usedPorts)) !== false) {
                                    unset($usedPorts[$key]);
                                }

                                $options = [];
                                for ($i = 1; $i <= $kapasitas; $i++) {
                                    $portKey = "Port $i";
                                    if (! in_array($portKey, $usedPorts)) {
                                        $options[$portKey] = $portKey;
                                    }
                                }

                                return $options;
                            })
                            ->searchable()
                            ->required(fn (callable $get) => $get('arah_interkoneksi') !== 'mmr'),

                        TextInput::make('port_switch')
                            ->label('Port Switch')
                            ->placeholder('Masukkan port switch interkoneksi')
                            ->hidden(fn (callable $get) => $get('arah_interkoneksi') === 'mmr'),

                        Select::make('port_mmr')
                            ->label('Port MMR')
                            ->hidden(fn (callable $get) => $get('arah_interkoneksi') !== 'mmr')
                            ->options(function (callable $get) {
                                $otbId = $get('tujuan_interkoneksi');
                                if (! $otbId) return [];

                                $otb = DataOTB::find($otbId);
                                if (! $otb) return [];

                                $kapasitas = (int) $otb->kapasitas_otb;

                                $usedPorts = \App\Models\DataInterkoneksi::where('tujuan_interkoneksi', $otbId)
                                    ->whereNotNull('port_mmr')
                                    ->pluck('port_mmr')
                                    ->toArray();

                                $currentPort = $get('port_mmr');
                                if ($currentPort && ($key = array_search($currentPort, $usedPorts)) !== false) {
                                    unset($usedPorts[$key]);
                                }

                                $options = [];
                                for ($i = 1; $i <= $kapasitas; $i++) {
                                    $portKey = "Port $i";
                                    if (! in_array($portKey, $usedPorts)) {
                                        $options[$portKey] = $portKey;
                                    }
                                }

                                return $options;
                            })
                            ->searchable()
                            ->required(fn (callable $get) => $get('arah_interkoneksi') === 'mmr'),

                        Radio::make('kabel_interkoneksi')
                        ->label('Tipe Kabel Interkoneksi')
                        ->options(['Fiber Optic' => 'Fiber Optic', 'UTP' => 'UTP'])
                        ->required()->inline(),

                        Radio::make('sfp_interkoneksi')
                        ->label('SFP Interkoneksi')
                        ->options(['GMDP' => 'GMDP', 'Pelanggan' => 'Pelanggan'])
                        ->required()->inline(),

                        TextInput::make('tipe_sfp')
                            ->label('Tipe SFP')
                            ->placeholder('e.g. SFP+, QSFP28'),

                        DatePicker::make('tanggal_interkoneksi')
                            ->label('Tanggal Interkoneksi')
                            ->placeholder('Masukkan Tanggal Request Interkoneksi')
                            ->native(false),

                        TextInput::make('kapasitas_interkoneksi')
                            ->label('Kapasitas')
                            ->placeholder('e.g. 1G, 10G'),

                        Radio::make('status_interkoneksi')
                        ->label('Status Interkoneksi')
                        ->options(['Aktif' => 'Aktif', 'Dismantle' => 'Dismantle', 'Progress' => 'Progress'])
                        ->required()->inline(),

                        Textarea::make('keterangan_interkoneksi')
                            ->label('Keterangan')
                            ->placeholder('Keterangan tambahan')
                            ->rows(3)
                            ->columnSpanFull(),
                    ])->columns(3)->columnSpanFull(),
            ]);
    }
}
