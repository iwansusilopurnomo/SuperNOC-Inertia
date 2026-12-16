<?php

namespace App\Filament\Resources\DaftarMetros\Schemas;

use Filament\Forms\Components\DateTimePicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;

class DaftarMetroForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make('Informasi Pelanggan & Sales')
                    ->description('Data identitas pelanggan dan penanggung jawab sales.')
                    ->icon('heroicon-o-user')
                    ->collapsible()
                    ->schema([
                        Select::make('nama_pelanggan')
                        ->label('Nama Pelanggan')
                        ->placeholder('Pilih reseller...')
                        ->required()
                        ->searchable()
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
                        }),
                        
                        TextInput::make('nama_sales')
                            ->label('Nama Sales')
                            ->placeholder('Masukkan nama sales')
                            ->required(),
                    ])->columns(2)->columnSpanFull(),

                Section::make('Informasi Layanan Metro')
                    ->description('Detail teknis dan kapasitas metro')
                    ->icon('heroicon-o-bolt')
                    ->collapsible()
                    ->schema([
                        TextInput::make('nama_metro')
                            ->label('Nama Vendor Metro')
                            ->placeholder('Masukkan nama metro / PT (contoh: LintasArta, iForte, FiberStar)')
                            ->live(onBlur: true)
                            ->afterStateUpdated(function ($state, callable $set) {
                                if ($state) {
                                    $normalized = \App\Models\DaftarMetro::normalizeNamaMetro((string) $state);
                                    if ($normalized !== $state) {
                                        $set('nama_metro', $normalized);
                                    }
                                }
                            })
                            ->dehydrateStateUsing(fn ($state) => \App\Models\DaftarMetro::normalizeNamaMetro($state))
                            ->datalist(fn () => array_keys(\App\Models\DaftarMetro::getKnownMetros()))
                            ->required(),
                        TextInput::make('site_metro')
                            ->label('Site Metro')
                            ->placeholder('Masukkan site metro')
                            ->required(),
                        TextInput::make('kapasitas_metro')
                            ->label('Kapasitas Metro')
                            ->placeholder('Masukkan kapasitas metro')
                            ->required(),
                        TextInput::make('id_metro')
                            ->label('ID Metro')
                            ->placeholder('Masukkan ID metro')
                            ->required(),
                    ])->columns(2)->columnSpanFull(),

                Section::make('Lokasi & Aktivasi')
                    ->description('Informasi lokasi dan tanggal aktivasi')
                    ->icon('heroicon-o-map-pin')
                    ->collapsible()
                    ->schema([
                        TextInput::make('alamat_originate')
                            ->label('Alamat Originate')
                            ->placeholder('Masukkan alamat originate')
                            ->required(),
                        TextInput::make('alamat_terminate')
                            ->label('Alamat Terminate')
                            ->placeholder('Masukkan alamat terminate')
                            ->required(),
                        DateTimePicker::make('aktivasi_metro')
                            ->label('Tanggal Aktivasi Metro')
                            ->placeholder('Pilih tanggal aktivasi')
                            ->required(),
                        Select::make('status_metro')
                            ->label('Status Metro')
                            ->placeholder('Pilih status metro')
                            ->options([
                                'aktif' => 'Aktif',
                                'nonaktif' => 'Nonaktif',
                                'progress' => 'Progress',
                                'pending' => 'Pending',
                            ])
                            ->native(false)
                            ->required(),
                    ])->columns(2)->columnSpanFull(),
            ]);
    }
}
