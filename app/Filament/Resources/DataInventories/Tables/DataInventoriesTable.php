<?php

namespace App\Filament\Resources\DataInventories\Tables;

// use Dom\Text;
// use Filament\Actions\BulkActionGroup;
use Filament\Actions\CreateAction;
use Filament\Actions\DeleteAction;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;

class DataInventoriesTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->heading('Daftar Barang Masuk')
            ->description('Daftar inventaris perangkat yang digunakan dalam infrastruktur jaringan.')
            ->defaultSort('tanggal_perangkat', 'desc')
            ->columns([
                TextColumn::make('nama_perangkat')->label('Nama Perangkat')->placeholder('-')->searchable(),
                TextColumn::make('kategori_perangkat')->label('Kategori')->placeholder('-')->searchable()->sortable(),
                TextColumn::make('vendor_perangkat')->label('Vendor')->placeholder('-')->searchable()->sortable(),
                TextColumn::make('tipe_perangkat')->label('Tipe/Model')->placeholder('-')->searchable(),
                TextColumn::make('sn_perangkat')->label('Serial Number')->placeholder('-')->searchable()->toggleable(),
                TextColumn::make('jumlah_perangkat')->label('Jumlah')->placeholder('-')->searchable(),
                TextColumn::make('lokasi_perangkat')->label('Lokasi')->placeholder('-')->searchable()->sortable(),
                TextColumn::make('tanggal_perangkat')->label('Tanggal Masuk')->placeholder('-')->searchable()->sortable()->toggleable()
                ->date('d M Y'),
                TextColumn::make('status_perangkat')->label('Status')->placeholder('-')->searchable()->sortable()
                ->badge()
                ->color(function ($state) {
                    return match ($state) {
                        'Aktif' => 'success',
                        'Rusak' => 'danger',
                        'Backup' => 'warning',
                        'Idle' => 'primary',
                        default => null,
                    };
                }),
                TextColumn::make('keterangan_perangkat')->label('Keterangan')->placeholder('-')->searchable()->sortable(),
            ])
            ->filters([
                //
            ])
            ->headerActions([
                CreateAction::make()
                    ->label('Tambah Barang Masuk')
                    ->icon('heroicon-o-plus')
                    ->color('primary'),
            ])
            ->recordActions([
                EditAction::make(),
                DeleteAction::make(),
            ])
            ->toolbarActions([
                    DeleteBulkAction::make(),
            ]);
    }
}
