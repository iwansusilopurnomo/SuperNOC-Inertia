<?php

namespace App\Filament\Resources\PurchaseOrders\Tables;

use App\Models\PurchaseOrder;
use Filament\Actions\Action;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\CreateAction;
use Filament\Actions\DeleteAction;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Actions\ViewAction;
use Filament\Forms\Components\Select;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\Filter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;

class PurchaseOrdersTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->heading('Manajemen Purchase Order')
            ->description('Daftar seluruh dokumen pesanan pembelian (PO) masuk, status pelacakan vendor, dan pengiriman lastmile.')
            ->defaultSort('created_at', 'desc')
            ->paginated([10, 25, 50, 200])
            ->columns([
                TextColumn::make('nama_pelanggan')->label('Nama Pelanggan')->searchable()->wrap()->placeholder('-'),
                TextColumn::make('nama_vendor')->label('Nama Vendor')->searchable()->wrap()->placeholder('-'),
                TextColumn::make('alamat_lastmile')->label('Alamat Lastmile')->limit(60)->wrap(),
                TextColumn::make('jenis_po')->label('Jenis PO')->searchable(),
                TextColumn::make('rfs_po')
                    ->label('RFS')
                    ->searchable()
                    ->default('ASAP')
                    ->formatStateUsing(fn($state) => ($state && $state !== 'ASAP') ? \Carbon\Carbon::parse($state)->format('d/m/Y') : 'ASAP'),
                TextColumn::make('status_po')
                    ->label('Status PO')
                    ->badge()
                    ->sortable()
                    ->searchable()
                    ->color(fn (string $state): string => match ($state) {
                        'Sent'      => 'info',
                        'Pending'   => 'warning',
                        'Rejected'  => 'danger',
                        'Completed' => 'success',
                        'Canceled'  => 'danger',
                        default     => 'gray',
                    })
                    ->formatStateUsing(fn($state) => match ($state) {
                        'Sent' => 'Terkirim',
                        'Pending' => 'Menunggu',
                        'Rejected' => 'Ditolak',
                        'Completed' => 'Selesai',
                        'Canceled' => 'Dibatalkan',
                        default => $state,
                    }),
            ])
            ->filters([
                Filter::make('nama_pelanggan')
                    ->form([
                        Select::make('nama_pelanggan')
                            ->label('Nama Pelanggan')
                            ->options(fn () => PurchaseOrder::query()
                                ->whereNotNull('nama_pelanggan')
                                ->distinct()
                                ->pluck('nama_pelanggan', 'nama_pelanggan')
                            )
                            ->searchable()
                            ->native(false),
                    ])
                    ->query(fn (Builder $query, array $data) => $query
                        ->when($data['nama_pelanggan'], fn ($q, $value) => $q->where('nama_pelanggan', $value))
                    )
                    ->indicateUsing(fn (array $data): array => 
                        $data['nama_pelanggan'] ? ["Pelanggan: {$data['nama_pelanggan']}"]:[]
                    ),

                Filter::make('nama_vendor')
                    ->label('Pilih Nama Vendor')
                    ->form([
                        Select::make('nama_vendor')
                            ->label('Nama Metro')
                            ->options(fn () => PurchaseOrder::query()
                                ->whereNotNull('nama_vendor')
                                ->distinct()
                                ->pluck('nama_vendor', 'nama_vendor')
                            )
                            ->placeholder('Semua Metro')
                            ->native(false),
                    ])
                    ->query(fn (Builder $query, array $data) => $query
                        ->when($data['nama_vendor'], fn ($q, $value) => $q->where('nama_vendor', $value))
                    ),
            ])
            ->headerActions([
                CreateAction::make()->label('Tambah Purchase Order')->icon('heroicon-o-plus')->color('primary'),
            ])
            ->recordActions([
                ViewAction::make(),
                EditAction::make(),
                DeleteAction::make(),
                Action::make('pdf')
                        ->label('Cetak PDF')
                        ->icon('heroicon-o-printer')
                        ->url(fn (PurchaseOrder $record) => route('print.purchase-order', $record))
                        ->color('success')
                        ->openUrlInNewTab(),
            ])
            ->toolbarActions([
                BulkActionGroup::make([
                    DeleteBulkAction::make(),
                ]),
            ]);
    }
}
