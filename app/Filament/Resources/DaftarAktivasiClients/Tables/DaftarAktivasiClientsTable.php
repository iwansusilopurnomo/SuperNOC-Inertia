<?php

namespace App\Filament\Resources\DaftarAktivasiClients\Tables;

// use Filament\Actions\BulkActionGroup;
use Filament\Actions\CreateAction;
use Filament\Actions\DeleteAction;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Actions\ViewAction;
// use Filament\Tables\Columns\Column;
use Filament\Tables\Columns\TextColumn;
// use Filament\Tables\Columns\IconColumn;
// use Filament\Tables\Columns\ImageColumn;
// use Filament\Tables\Columns\ToggleColumn;
use Filament\Tables\Table;

class DaftarAktivasiClientsTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->heading('Aktivasi Client')
            ->description('Daftar client yang sudah atau sedang diaktivasi layanan.')
            ->columns([
                TextColumn::make('nama_pelanggan')->label('Nama Pelanggan')->sortable(),
                TextColumn::make('nama_layanan')->label('Nama Layanan')->sortable(),
                TextColumn::make('kapasitas_layanan')->label('Kapasitas Layanan'),
                TextColumn::make('vlan_id')->label('VLAN ID'),
                TextColumn::make('nama_metro')->label('Nama Metro'),
                TextColumn::make('site_metro')->label('Site Metro'),
                TextColumn::make('kapasitas_metro')->label('Kapasitas Metro'),
                TextColumn::make('activation_date')->label('Tanggal Aktivasi'),
            ])
            ->filters([
                //
            ])
            ->headerActions([
                CreateAction::make()->label('Tambah Aktivasi Client')->icon('heroicon-o-plus')->color('primary'),
            ])
            ->recordActions([
                ViewAction::make(),
                EditAction::make(),
                DeleteAction::make(),
            ])
            ->toolbarActions([
                // BulkActionGroup::make([
                    DeleteBulkAction::make(),
                // ]),
            ]);
    }
}
