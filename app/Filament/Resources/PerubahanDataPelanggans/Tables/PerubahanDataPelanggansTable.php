<?php

namespace App\Filament\Resources\PerubahanDataPelanggans\Tables;

use App\Models\PerubahanDataPelanggan;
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
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\HtmlString;

class PerubahanDataPelanggansTable
{
    /**
     * Format repeater array (kecepatan) to readable string.
     */
    private static function formatKecepatanState(mixed $raw): string
    {
        if (is_array($raw)) {
            $items = collect($raw)->pluck('item')->filter()->values();
            if ($items->isEmpty()) {
                return '-';
            }
            return $items->map(fn($v) => preg_replace('/\D/', '', (string) $v) . ' Mbps')->implode(', ');
        }
        if (is_string($raw) && $raw !== '') {
            return preg_replace('/[^0-9]/', '', $raw) . ' Mbps';
        }
        return '-';
    }

    /**
     * Format repeater array (biaya) to readable rupiah string.
     */
    private static function formatBiayaState(mixed $raw): string
    {
        if (is_array($raw)) {
            $items = collect($raw)->pluck('item')->filter()->values();
            if ($items->isEmpty()) {
                return '-';
            }
            return $items->map(function ($v) {
                $n = preg_replace('/[^0-9]/', '', (string) $v);
                return $n === '' ? 'Rp.,-' : 'Rp. ' . number_format((int) $n, 0, ',', '.');
            })->implode(', ');
        }
        if (is_string($raw) && $raw !== '') {
            $n = preg_replace('/[^0-9]/', '', $raw);
            return $n === '' ? 'Rp.,-' : 'Rp. ' . number_format((int) $n, 0, ',', '.');
        }
        return '-';
    }

    public static function configure(Table $table): Table
    {
        return $table
            ->heading('Form Perubahan Data Pelanggan')
            ->description('Daftar seluruh perubahan data pelanggan GMDP.')
            ->defaultSort('created_at', 'desc')
            ->paginated([10, 25, 50, 100])
            ->columns([
                TextColumn::make('nama_pelanggan_lama')
                    ->label('Nama Pelanggan')
                    ->searchable()
                    ->wrap()
                    ->placeholder('-'),
                TextColumn::make('kecepatan_lama')
                    ->label('Kecepatan Lama')
                    ->getStateUsing(fn (Model $record) => self::formatKecepatanState($record->kecepatan_lama))
                    ->placeholder('-'),
                TextColumn::make('kecepatan_baru')
                    ->label('Kecepatan Baru')
                    ->getStateUsing(fn (Model $record) => self::formatKecepatanState($record->kecepatan_baru))
                    ->placeholder('-'),
                TextColumn::make('biaya_bulanan_lama')
                    ->label('Biaya Bulanan Lama')
                    ->getStateUsing(fn (Model $record) => self::formatBiayaState($record->biaya_bulanan_lama))
                    ->sortable()
                    ->placeholder('-'),
                TextColumn::make('biaya_bulanan_baru')
                    ->label('Biaya Bulanan Baru')
                    ->getStateUsing(fn (Model $record) => self::formatBiayaState($record->biaya_bulanan_baru))
                    ->sortable()
                    ->placeholder('-'),
                TextColumn::make('tanggal_efektif')
                    ->label('Tanggal Perubahan')
                    ->date('d/m/Y')
                    ->sortable()
                    ->placeholder('-'),
                TextColumn::make('attachments')
                    ->label('Surat TTD')
                    ->getStateUsing(fn (Model $record) => (is_array($record->attachments) ? (count($record->attachments) > 0) : (!empty($record->attachments))) ? 'Sudah Ditandatangani' : 'Belum Ditandatangani')
                    ->badge()
                    ->color(fn (?string $state): string => $state === 'Belum Ditandatangani' ? 'danger' : 'success'),
                TextColumn::make('status')
                    ->label('Status')
                    ->badge()
                    ->sortable()
                    ->formatStateUsing(fn (?string $state) => $state ? ucfirst($state) : '-')
                    ->color(fn (string $state): string => match ($state) {
                        'pending' => 'warning',
                        'progress' => 'info',
                        'selesai' => 'success',
                        'batal' => 'danger',
                        default => 'gray',
                    }),
                // TextColumn::make('created_at')
                //     ->label('Dibuat')
                //     ->dateTime('d/m/Y H:i')
                //     ->sortable(),
            ])
            ->filters([
                SelectFilter::make('status')
                    ->label('Status')
                    ->native(false)
                    ->options([
                        'pending' => 'Pending',
                        'progress' => 'Progress',
                        'selesai' => 'Selesai',
                        'batal' => 'Batal',
                    ]),
                Filter::make('nama_pelanggan_lama')
                    ->form([
                        Select::make('nama_pelanggan_lama')
                            ->label('Nama Pelanggan')
                            ->options(fn () => PerubahanDataPelanggan::query()
                                ->whereNotNull('nama_pelanggan_lama')
                                ->distinct()
                                ->pluck('nama_pelanggan_lama', 'nama_pelanggan_lama')
                            )
                            ->searchable()
                            ->native(false),
                    ])
                    ->query(fn (Builder $query, array $data) => $query
                        ->when($data['nama_pelanggan_lama'] ?? null, fn ($q, $value) => $q->where('nama_pelanggan_lama', $value))
                    ),
            ])
            ->headerActions([
                CreateAction::make()->label('Tambah Perubahan Data')->icon('heroicon-o-plus')->color('primary'),
            ])
            ->recordActions([
                ViewAction::make(),
                EditAction::make(),
                DeleteAction::make(),
                Action::make('pdf')
                    ->label('Cetak PDF')
                    ->icon('heroicon-o-printer')
                    ->url(fn (Model $record) => route('print.fpdp', $record))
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
