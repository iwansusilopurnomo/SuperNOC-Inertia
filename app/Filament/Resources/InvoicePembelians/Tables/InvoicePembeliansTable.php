<?php

namespace App\Filament\Resources\InvoicePembelians\Tables;

use App\Models\InvoicePembelian;
use Filament\Actions\Action;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\CreateAction;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;

class InvoicePembeliansTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->heading('Invoice Penjualan')
            ->description('Daftar Invoice Penjulana GMDP')
            ->defaultSort('created_at', 'desc')
            ->paginated([10, 25, 50, 200])
            ->defaultPaginationPageOption(10)
            ->filtersTriggerAction(
                fn (Action $action) => $action
                    ->icon('heroicon-o-funnel')
            )
            ->columns([
                TextColumn::make('nama_pelanggan')
                    ->label('Nama Pelanggan')
                    ->searchable()
                    ->sortable()
                    ->alignCenter()
                    ->wrap(),

                TextColumn::make('alamat_pelanggan')
                    ->label('Alamat')
                    ->searchable()
                    ->alignCenter()
                    ->wrap()
                    ->limit(30)
                    ->toggleable(isToggledHiddenByDefault: true),

                TextColumn::make('npwp_pelanggan')
                    ->label('NPWP')
                    ->description('Nomor pokok wajib pajak')
                    ->searchable()
                    ->toggleable(isToggledHiddenByDefault: true),

                TextColumn::make('total_pembelian')
                    ->label('Total Sebelum PPN')
                    ->money('IDR')
                    ->alignCenter()
                    ->sortable(),

                TextColumn::make('ppn_pembelian')
                    ->label('PPN (11%)')
                    ->money('IDR')
                    ->alignCenter()
                    ->sortable(),
                    // ->toggleable(isToggledHiddenByDefault: true),

                TextColumn::make('harga_pembelian')
                    ->label('Total Tagihan Setelah PPN')
                    ->money('IDR')
                    ->sortable()
                    ->alignCenter()
                    ->weight('bold'),

                TextColumn::make('status_pembayaran')
                    ->label('Status')
                    ->badge()
                    ->formatStateUsing(fn (string $state): string => $state === 'PAID' ? 'Sudah Lunas' : 'Belum Lunas')
                    ->color(fn (string $state): string => $state === 'PAID' ? 'success' : 'danger')
                    ->alignCenter()
                    ->sortable(),

                TextColumn::make('tanggal_pembelian')
                    ->label('Tanggal Invoice Dikeluarkan')
                    ->date('d/m/Y')
                    ->alignCenter()
                    ->sortable(),

                TextColumn::make('tempo_pembelian')
                    ->label('Jatuh Tempo')
                    ->description('Batas waktu pembayaran')
                    ->date('d/m/Y')
                    ->alignCenter()
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),

                TextColumn::make('created_at')
                    ->label('Dibuat')
                    ->description('Waktu input ke sistem')
                    ->dateTime('d/m/Y H:i')
                    ->alignCenter()
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
            ])
            ->filters([
                //
            ])
            ->headerActions([
                CreateAction::make()
                    ->label('Buat Invoice')
                    ->icon('heroicon-o-plus')
                    ->color('primary'),
            ])
            ->recordActions([
                EditAction::make()
                    ->label('Edit'),
                DeleteAction::make(),
                Action::make('pdf')
                    ->label('Cetak PDF')
                    ->icon('heroicon-o-printer')
                    ->color('success')
                    ->url(fn (InvoicePembelian $record) => route('invoice-pembelian.print-pdf', $record))
                    ->openUrlInNewTab(),
            ])
            ->toolbarActions([
                // BulkActionGroup::make([
                    DeleteBulkAction::make(),
                // ]),
            ]);
    }
}