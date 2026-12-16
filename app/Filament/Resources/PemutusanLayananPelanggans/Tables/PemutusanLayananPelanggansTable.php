<?php

namespace App\Filament\Resources\PemutusanLayananPelanggans\Tables;

use App\Models\PemutusanLayananPelanggan;
use Filament\Actions\Action;
use Filament\Actions\ActionGroup;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\CreateAction;
use Filament\Actions\DeleteAction;
use Filament\Actions\ViewAction;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Columns\BadgeColumn;
use Filament\Tables\Table;

class PemutusanLayananPelanggansTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->heading('Pemutusan Layanan Pelanggan')
            ->description('Daftar seluruh surat permohonan pemutusan layanan internet pelanggan GMDP.')
            ->columns([
                TextColumn::make('nama_pelanggan')->label('Nama Pelanggan')->searchable()->sortable(),
                TextColumn::make('tanggal_surat')->label('Tanggal Surat')->date('d F Y')->sortable(),
                TextColumn::make('vendorTujuan.nama_vendor')->label('Vendor Tujuan')->searchable()->sortable(),
                TextColumn::make('vendorLayanan.nama_vendor')->label('Vendor Layanan')->searchable()->sortable(),
                TextColumn::make('jenis_layanan')->label('Layanan')->limit(30)->wrap(),
                TextColumn::make('tanggal_terminate')->label('Tanggal Terminate')->date('d F Y')->sortable(),
            ])
            ->filters([
                //
            ])
            ->headerActions([
                CreateAction::make()
                    ->label('Buat Form Pemutusan Layanan')
                    ->icon('heroicon-o-plus')
                    ->color('primary'),
            ])
            ->recordActions([
                ViewAction::make(),
                EditAction::make(),
                DeleteAction::make(),
                Action::make('pdf')
                    ->label('Cetak PDF')
                    ->icon('heroicon-o-printer')
                    ->url(fn (PemutusanLayananPelanggan $record) => url("/print-pemutusan-layanan/{$record->id}"))
                    ->openUrlInNewTab()
                    ->color('success')
                    ->url(fn (PemutusanLayananPelanggan $record) => url("/print-pemutusan-layanan/{$record->id}")),
            ])
            ->toolbarActions([
                // BulkActionGroup::make([
                    DeleteBulkAction::make(),
                // ]),
            ]);
    }
}
