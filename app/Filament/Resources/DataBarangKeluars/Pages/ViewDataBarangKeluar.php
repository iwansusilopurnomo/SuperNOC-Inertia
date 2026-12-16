<?php

namespace App\Filament\Resources\DataBarangKeluars\Pages;

use App\Filament\Resources\DataBarangKeluars\DataBarangKeluarResource;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Infolists\Components\ImageEntry;
use Filament\Infolists\Components\TextEntry;
use Filament\Resources\Pages\ViewRecord;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;

class ViewDataBarangKeluar extends ViewRecord
{
    protected static string $resource = DataBarangKeluarResource::class;

    protected static ?string $title = 'Detail Barang Keluar';

    protected static ?string $breadcrumb = 'Detail';

    protected function getHeaderActions(): array
    {
        return [
            EditAction::make(),
            DeleteAction::make(),
        ];
    }

    public function infolist(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make('Detail Barang Keluar')
                    ->icon('heroicon-o-truck')
                    ->description('Informasi utama terkait perangkat yang keluar dari inventory.')
                    ->schema([
                        TextEntry::make('inventory.nama_perangkat')
                            ->icon('heroicon-o-server')
                            ->label('Nama Perangkat'),
                            
                        TextEntry::make('jumlah_keluar')
                            ->icon('heroicon-o-hashtag')
                            ->label('Jumlah Barang'),
                            
                        TextEntry::make('tanggal_keluar')
                            ->label('Tanggal Keluar')
                            ->icon('heroicon-o-calendar-days')
                            ->date(),
                            
                        TextEntry::make('lokasi_keluar')
                            ->label('Tujuan Pengiriman')
                            ->icon('heroicon-o-map-pin'),
                            
                        TextEntry::make('keterangan_keluar')
                            ->icon('heroicon-o-pencil-square')
                            ->label('Keterangan Tambahan')
                            ->columnSpanFull()
                            ->placeholder('-'),
                    ])
                    ->columns(2)
                    ->columnSpanFull()
                    ->collapsible(),

                Section::make('Dokumen & Foto Perangkat')
                    ->icon('heroicon-o-photo')
                    ->description('Lampiran fisik surat jalan dan kondisi perangkat.')
                    ->schema([
                        ImageEntry::make('foto_keluar') 
                            ->label('Foto Surat Jalan / Perangkat Keluar')
                            ->square()
                            ->height(250)
                            ->extraImgAttributes(['class' => 'rounded-lg border']),
                    ])
                    ->columns(2)
                    ->columnSpanFull()
                    ->collapsible(),
            ]);
    }
}