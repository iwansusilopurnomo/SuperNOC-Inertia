<?php

namespace App\Filament\Resources\Kwitansis\Tables;

use App\Models\Kwitansi;
use Filament\Actions\Action;
use Filament\Actions\CreateAction;
use Filament\Actions\DeleteAction;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;

class KwitansisTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->heading('Kwitansi Pembayaran')
            ->description('Daftar kwitansi pembayaran GMDP')
            ->defaultSort('created_at', 'desc')
            ->paginated([10, 25, 50, 100])
            ->defaultPaginationPageOption(10)
            ->columns([
                TextColumn::make('nomor_kwitansi')
                    ->label('No. Kwitansi')
                    ->getStateUsing(fn (Kwitansi $record): string => $record->display_nomor)
                    ->searchable()
                    ->sortable()
                    ->alignCenter()
                    ->badge()
                    ->color('info'),

                TextColumn::make('telah_terima_dari')
                    ->label('Telah Terima Dari')
                    ->searchable()
                    ->sortable()
                    ->wrap()
                    ->weight('semibold'),

                TextColumn::make('nominal_uang')
                    ->label('Nominal')
                    ->money('IDR')
                    ->sortable()
                    ->alignRight()
                    ->weight('bold')
                    ->color('success'),

                TextColumn::make('untuk_pembayaran')
                    ->label('Untuk Pembayaran')
                    ->searchable()
                    ->wrap()
                    ->limit(50),

                TextColumn::make('tanggal')
                    ->label('Tanggal Kwitansi')
                    ->date('d/m/Y')
                    ->alignCenter()
                    ->sortable(),

                TextColumn::make('pic_handle')
                    ->label('PIC Handle')
                    ->badge()
                    ->color('primary')
                    ->searchable()
                    ->sortable()
                    ->alignCenter(),

                TextColumn::make('penandatangan')
                    ->label('Bagian / Divisi')
                    ->alignCenter()
                    ->toggleable(isToggledHiddenByDefault: true),

                TextColumn::make('created_at')
                    ->label('Dibuat')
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
                    ->label('Buat Kwitansi')
                    ->icon('heroicon-o-plus')
                    ->color('primary'),
            ])
            ->recordActions([
                EditAction::make()
                    ->label('Edit'),
                DeleteAction::make(),
                Action::make('pdf')
                    ->label('Cetak Kwitansi')
                    ->icon('heroicon-o-printer')
                    ->color('success')
                    ->url(fn (Kwitansi $record) => route('kwitansi.print-pdf', $record))
                    ->openUrlInNewTab(),
            ])
            ->toolbarActions([
                DeleteBulkAction::make(),
            ]);
    }
}
