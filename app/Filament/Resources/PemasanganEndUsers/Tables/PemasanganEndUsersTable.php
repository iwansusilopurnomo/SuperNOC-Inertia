<?php

namespace App\Filament\Resources\PemasanganEndUsers\Tables;

use App\Models\PemasanganEndUser;
// use Filament\Actions\BulkActionGroup;
use Filament\Actions\CreateAction;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Tables\Columns\TextColumn;
// use Filament\Tables\Filters\Filter;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
// use Illuminate\Database\Eloquent\Builder;

class PemasanganEndUsersTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->heading('Pemasangan End User')
            ->description('Daftar pemasangan end user, termasuk informasi kontak, paket, dan tanggal request/aktif.')
            ->columns([
                TextColumn::make('nama_enduser')->label('Nama')->searchable()->sortable(),
                TextColumn::make('telp_enduser')->label('Telepon')->toggleable(isToggledHiddenByDefault: true),
                TextColumn::make('alamat_enduser')->label('Alamat')->wrap()->toggleable(isToggledHiddenByDefault: true),
                TextColumn::make('bulanan_enduser')->label('Paket Bulanan')->sortable(),
                TextColumn::make('pemasangan_enduser')->label('Biaya Pemasangan')->toggleable(),
                TextColumn::make('request_enduser')->label('Tanggal Request')->dateTime()->sortable(),
                TextColumn::make('active_enduser')->label('Tanggal Aktif')->dateTime()->sortable()->toggleable(),
            ])
            ->filters([
                SelectFilter::make('bulanan_enduser')
                    ->label('Paket Bulanan')
                    ->options(fn () => PemasanganEndUser::query()->whereNotNull('bulanan_enduser')->distinct()->pluck('bulanan_enduser', 'bulanan_enduser'))
                    ->placeholder('Semua Paket')
                    ->native(false),


            ])
            ->headerActions([
                CreateAction::make()
                    ->label('Tambah Data Pemasangan Baru')
                    ->icon('heroicon-o-plus')
                    ->color('primary'),
                    // ->modal(),
            ])
            ->recordActions([
                EditAction::make(),
            ])
            ->toolbarActions([
                // BulkActionGroup::make([
                    DeleteBulkAction::make(),
                // ]),
            ]);
    }
}
