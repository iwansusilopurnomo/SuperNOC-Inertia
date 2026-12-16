<?php

namespace App\Filament\Resources\DataBarangKeluars\Tables;

use Filament\Actions\CreateAction;
use Filament\Actions\DeleteAction;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Actions\ViewAction;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;

class DataBarangKeluarsTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->heading('Daftar Barang Keluar')
            ->description('Daftar perangkat yang keluar dari inventory, termasuk informasi terkait seperti tanggal keluar, lokasi tujuan, dan keterangan lainnya.')
            ->defaultSort('tanggal_keluar', 'desc')
            ->columns([
                TextColumn::make('inventory.nama_perangkat')->label('Nama Perangkat')->placeholder('-')->searchable(),
                TextColumn::make('jumlah_keluar')->label('Jumlah Keluar')->placeholder('-')->searchable(),
                TextColumn::make('tanggal_keluar')->label('Tanggal Keluar')->placeholder('-')->searchable()->sortable()->date('d M Y'),
                TextColumn::make('lokasi_keluar')->label('Lokasi Tujuan')->placeholder('-')->searchable()->sortable(),
                TextColumn::make('keterangan_keluar')->label('Keterangan')->placeholder('-')->searchable()->sortable()->toggleable(),
            ])
            ->filters([
                //
            ])
            ->recordActions([
                EditAction::make(),
                ViewAction::make(),
                DeleteAction::make(),
            ])
            ->headerActions([
                CreateAction::make()
                    ->label('Tambah Barang Keluar')
                    ->icon('heroicon-o-plus')
                    ->color('primary'),
            ])
            ->toolbarActions([
                // BulkActionGroup::make([
                    DeleteBulkAction::make(),
                // ]),
            ]);
    }
}
