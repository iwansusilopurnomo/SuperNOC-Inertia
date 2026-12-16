<?php

namespace App\Filament\Resources\KunjunganPerusahaans\Schemas;

use Filament\Forms\Components\DatePicker;
// use Filament\Forms\Components\DateTimePicker;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Saade\FilamentAutograph\Forms\Components\SignaturePad;

class KunjunganPerusahaanForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make('Informasi Kunjungan')
                    ->description('Detail teknisi, perusahaan tujuan, serta waktu pelaksanaan kunjungan')
                    ->icon('heroicon-o-building-office-2')
                    ->schema([
                        TextInput::make('nama_teknisi')
                            ->label('Nama Teknisi')
                            ->required()
                            ->placeholder('Masukkan nama teknisi yang bertugas'),

                        TextInput::make('nama_perusahaan')
                            ->label('Nama Perusahaan')
                            ->required()
                            ->placeholder('Masukkan nama perusahaan tujuan'),

                        TextInput::make('tujuan_kunjungan')
                            ->label('Tujuan Kunjungan')
                            ->required()
                            ->placeholder('Masukkan tujuan kunjungan'),

                        DatePicker::make('tanggal_kunjungan')
                            ->label('Tanggal Kunjungan')
                            ->placeholder('Pilih tanggal kunjungan')
                            ->required()
                            ->native(false)
                            ->seconds(false),
                    ])
                    ->columns(2)
                    ->columnSpanFull(),

                Section::make('Detail & Catatan Kunjungan')
                    ->description('Informasi penanggung jawab lapangan dan ringkasan hasil kunjungan')
                    ->icon('heroicon-o-document-text')
                    ->schema([
                        TextInput::make('pic_perusahaan')
                            ->label('PIC Perusahaan')
                            ->required()
                            ->placeholder('Masukkan nama PIC perusahaan'),

                        Textarea::make('keterangan_kunjungan')
                            ->label('Keterangan / Catatan Kunjungan')
                            ->required()
                            ->placeholder('Masukkan rincian pekerjaan atau hasil kunjungan')
                            ->rows(3),
                    ])
                    ->columns(1)
                    ->columnSpanFull(),

                Section::make('Verifikasi & Paraf')
                    ->description('Tanda tangan pengesahan dari teknisi bertugas dan pihak perusahaan')
                    ->icon('heroicon-o-pencil-square')
                    ->schema([
                        SignaturePad::make('paraf_teknisi')
                            ->label('Paraf Teknisi On Site')
                            ->required()
                            ->penColor('#000000')
                            ->penColorOnDark('#ffffff'),

                        SignaturePad::make('paraf_pic')
                            ->label('Paraf PIC Perusahaan')
                            ->required()
                            ->penColor('#000000')
                            ->penColorOnDark('#ffffff'),
                    ])
                    ->columns(2)
                    ->columnSpanFull(),
            ]);
    }
}