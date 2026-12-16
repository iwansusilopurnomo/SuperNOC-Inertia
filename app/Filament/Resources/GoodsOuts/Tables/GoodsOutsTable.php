<?php

namespace App\Filament\Resources\GoodsOuts\Tables;

use Filament\Actions\BulkActionGroup;
use Filament\Actions\CreateAction;
use Filament\Actions\DeleteAction;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Actions\ViewAction;
use Filament\Actions\Action;
use Filament\Actions\ActionGroup;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use App\Models\GoodsOut;

class GoodsOutsTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->heading('Form Surat Keluar Barang')
            ->description('Daftar Surat Keluar Barang dari Rack GMDP')
            ->defaultSort('created_at', 'desc')
            ->paginated([10, 25, 50, 200])
            ->defaultPaginationPageOption(10)
            ->filtersTriggerAction(
                fn (Action $action) => $action
                    ->icon('heroicon-o-funnel')
            )
            ->columns([
                TextColumn::make('nama_pelanggan')->label('Nama Pelanggan')->searchable(),
                TextColumn::make('vendor_perangkat')->label('Vendor')->searchable(),
                TextColumn::make('jenis_perangkat')->label('Jenis')->searchable(),
                TextColumn::make('tipe_perangkat')->label('Tipe')->wrap()->searchable(),
                TextColumn::make('sn_perangkat')->label('Serial Number')->searchable(),
                TextColumn::make('dc_perangkat')->label('Data Center')->searchable(),
                TextColumn::make('rack_perangkat')->label('Rack')->searchable(),
                TextColumn::make('tanggal_perangkat')->label('Tanggal Keluar')->searchable(),
                TextColumn::make('status_perangkat')
                    ->label('Status Perangkat')
                    ->badge()
                    ->icon(fn (string $state): string => match ($state) {
                        'Pending'   => 'heroicon-m-clock',
                        'Disetujui' => 'heroicon-m-check-circle',
                        'Selesai'   => 'heroicon-m-document-check',
                        default     => 'heroicon-m-question-mark-circle',
                    })
                    ->color(fn (string $state): string => match ($state) {
                        'Pending'   => 'warning',
                        'Disetujui' => 'success',
                        'Selesai'   => 'info',
                        default     => 'gray',
                    })
                    ->searchable(),
            ])
            ->filters([
                SelectFilter::make('nama_pelanggan')
                    ->label('Nama Pelanggan')
                    ->native(false)
                    ->options(fn () => GoodsOut::query()
                        ->distinct()
                        ->whereNotNull('nama_pelanggan')
                        ->pluck('nama_pelanggan', 'nama_pelanggan')
                        ->toArray()
                    ),

                SelectFilter::make('jenis_perangkat')
                    ->label('Jenis Perangkat')
                    ->native(false)
                    ->options(fn () => GoodsOut::query()
                        ->distinct()
                        ->whereNotNull('jenis_perangkat')
                        ->pluck('jenis_perangkat', 'jenis_perangkat')
                        ->toArray()
                    ),

                SelectFilter::make('rack_perangkat')
                    ->label('Rack Perangkat')
                    ->native(false)
                    ->options(function () {
                        $racks = GoodsOut::query()
                            ->pluck('rack_perangkat')
                            ->flatten()
                            ->unique()
                            ->filter()
                            ->sort()
                            ->values();

                        return $racks->combine($racks)->toArray();
                    })
                    ->query(function ($query, array $data) {
                        if (!empty($data['value'])) {
                            $query->whereJsonContains('rack_perangkat', $data['value']);
                        }
                    }),

                SelectFilter::make('vendor_perangkat')
                    ->label('Vendor Perangkat')
                    ->native(false)
                    ->options(fn () => GoodsOut::query()
                        ->distinct()
                        ->whereNotNull('vendor_perangkat')
                        ->pluck('vendor_perangkat', 'vendor_perangkat')
                        ->toArray()
                    ),

                SelectFilter::make('status_perangkat')
                    ->label('Status Perangkat')
                    ->native(false)
                    ->options([
                        'Pending'   => 'Pending',
                        'Disetujui' => 'Disetujui',
                        'Selesai'   => 'Selesai',
                    ]),
            ])
            ->recordActions([
                ViewAction::make(),
                EditAction::make(),
                DeleteAction::make(),
                ActionGroup::make([
                    Action::make('pdf_goods_out_gmdp')
                        ->label('Surat Keluar Barang GMDP')
                        ->icon('heroicon-o-document-text')
                        ->url(fn ($record) => route('print.goods-out-gmdp', $record))
                        ->openUrlInNewTab(),
                    Action::make('pdf_goods_out_gmis')
                        ->label('Surat Keluar Barang GMIS')
                        ->icon('heroicon-o-document-text')
                        ->url(fn ($record) => route('print.goods-out-gmis', $record))
                        ->openUrlInNewTab(),
                ])->label('Cetak PDF')->icon('heroicon-m-printer')->color('info'),
            ])
            ->headerActions([
                CreateAction::make()
                    ->label('Tambah Surat Keluar Barang')
                    ->icon('heroicon-o-plus')
                    ->color('primary'),
            ])
            ->toolbarActions([
                BulkActionGroup::make([
                    DeleteBulkAction::make(),
                ]),
            ]);
    }
}