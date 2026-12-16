<?php

namespace App\Filament\Resources\DaftarVendors\Tables;

use Filament\Actions\BulkActionGroup;
use Filament\Actions\CreateAction;
use Filament\Actions\DeleteAction;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Actions\ViewAction;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;

class DaftarVendorsTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->heading('Manajemen Vendor')
            ->description('Lihat, tambah, atau perbarui informasi detail mengenai vendor.')
            ->columns([
                TextColumn::make('nama_vendor')
                ->label('Nama Vendor')
                ->sortable(),
                TextColumn::make('alamat_vendor')
                ->wrap()
                ->label('Alamat Vendor'),
                TextColumn::make('otc_vendor')
                ->label('OTC Vendor')
                ->formatStateUsing(function ($state) {
                    if ($state === null || $state === '') return '-';
                    $numeric = preg_replace('/\D/', '', (string) $state);
                    return $numeric === '' ? '-' : 'Rp ' . number_format((int) $numeric, 0, ',', '.');
                }),
                TextColumn::make('payment_vendor')
                ->label('Payment Vendor'),
                TextColumn::make('nama_sales')
                ->label('Nama Sales'),
                TextColumn::make('acc_vendor')
                ->label('Account Vendor')
                ->sortable(),
            ])
            ->filters([
                //
            ])
            ->headerActions([
                CreateAction::make()->label('Tambah Daftar Vendor')->icon('heroicon-o-plus')->color('primary'),
            ])
            ->recordActions([
                EditAction::make(),
                ViewAction::make(),
                DeleteAction::make(),
            ])
            ->toolbarActions([
                BulkActionGroup::make([
                    DeleteBulkAction::make(),
                ]),
            ]);
    }
}
