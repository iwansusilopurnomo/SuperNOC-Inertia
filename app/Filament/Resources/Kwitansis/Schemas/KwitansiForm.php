<?php

namespace App\Filament\Resources\Kwitansis\Schemas;

use App\Helpers\TerbilangHelper;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Components\Grid;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Utilities\Set;
use Filament\Schemas\Schema;

class KwitansiForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make('Informasi Kwitansi')
                    ->description('Masukkan data transaksi untuk pencetakan kwitansi.')
                    ->schema([
                        TextInput::make('nomor_kwitansi')
                            ->label('Nomor Kwitansi')
                            ->default(fn () => \App\Models\Kwitansi::generateNextNomor())
                            ->placeholder('Contoh: 01/KWT/GMDP/202610')
                            ->helperText('Format otomatis: xx/KWT/GMDP/tahunbulan')
                            ->maxLength(100),

                        TextInput::make('telah_terima_dari')
                            ->label('Telah Terima Dari')
                            ->required()
                            ->maxLength(255)
                            ->placeholder('Contoh: Bandis Tri Wahyudiono')
                            ->columnSpanFull(),

                        TextInput::make('nominal_uang')
                            ->label('Nominal Uang')
                            ->required()
                            ->numeric()
                            ->prefix('Rp')
                            ->placeholder('Contoh: 3115144')
                            ->live(onBlur: true)
                            ->afterStateUpdated(function (Set $set, $state) {
                                if (!empty($state)) {
                                    $set('terbilang', TerbilangHelper::make($state));
                                }
                            }),

                        Textarea::make('terbilang')
                            ->label('Uang Sejumlah (Terbilang)')
                            ->rows(2)
                            ->placeholder('Otomatis terisi saat nominal uang diisi...')
                            ->helperText('Otomatis dihitung dari nominal uang. Anda juga dapat mengubahnya secara manual.')
                            ->columnSpanFull(),

                        Textarea::make('untuk_pembayaran')
                            ->label('Untuk Pembayaran')
                            ->required()
                            ->rows(3)
                            ->placeholder('Contoh: Pembayaran Pajak Periode Agustus 2026')
                            ->columnSpanFull(),

                        DatePicker::make('tanggal')
                            ->label('Tanggal Kwitansi')
                            ->default(now())
                            ->native(false)
                            ->required(),

                        TextInput::make('tempat')
                            ->label('Kota / Tempat')
                            ->default('Sukoharjo')
                            ->required()
                            ->maxLength(100),

                        Select::make('pic_handle')
                            ->label('PIC Handle')
                            ->options([
                                'Mutiara Zahwa' => 'Mutiara Zahwa',
                                'Lia Lestari'   => 'Lia Lestari',
                                'Yohana'        => 'Yohana',
                            ])
                            ->default('Mutiara Zahwa')
                            ->native(false)
                            ->required()
                            ->helperText('Tanda tangan digital akan otomatis disematkan sesuai PIC yang dipilih'),

                        TextInput::make('penandatangan')
                            ->label('Bagian / Divisi')
                            ->default('Finance')
                            ->maxLength(100),
                    ])
                    ->columns(2),
            ]);
    }
}
