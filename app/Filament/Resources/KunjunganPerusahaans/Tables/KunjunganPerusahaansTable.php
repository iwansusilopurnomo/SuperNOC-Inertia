<?php

namespace App\Filament\Resources\KunjunganPerusahaans\Tables;

use Filament\Actions\Action;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\CreateAction;
use Filament\Actions\DeleteAction;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Actions\ViewAction;
use Filament\Forms\Components\DatePicker;
use Filament\Tables\Columns\ImageColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\Filter;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;

class KunjunganPerusahaansTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->heading('Daftar Kunjungan Perusahaan')
            ->description('Kelola dan pantau seluruh riwayat kunjungan teknisi ke perusahaan')
            ->defaultSort('time_start', 'desc')
            ->paginated([10, 25, 50, 200, 300])
            ->defaultPaginationPageOption(10)
            ->filtersTriggerAction(
                fn (Action $action) => $action
                    ->icon('heroicon-o-funnel')
            )
            ->columns([
                TextColumn::make('nama_teknisi')
                    ->label('Nama Teknisi')
                    ->searchable()
                    ->sortable(),

                TextColumn::make('nama_perusahaan')
                    ->label('Nama Perusahaan')
                    ->searchable()
                    ->sortable(),

                TextColumn::make('tujuan_kunjungan')
                    ->label('Tujuan Kunjungan')
                    ->searchable()
                    ->limit(30),

                TextColumn::make('tanggal_kunjungan')
                    ->label('Tanggal Kunjungan')
                    ->dateTime('d M Y, H:i')
                    ->sortable(),

                TextColumn::make('pic_perusahaan')
                    ->label('PIC Perusahaan')
                    ->searchable(),

                ImageColumn::make('paraf_teknisi')
                    ->label('Paraf Teknisi')
                    ->toggleable(isToggledHiddenByDefault: true),

                ImageColumn::make('paraf_pic')
                    ->label('Paraf PIC')
                    ->toggleable(isToggledHiddenByDefault: true),
            ])
            ->filters([
                Filter::make('tanggal_kunjungan_range')
                    ->label('Rentang Tanggal')
                    ->form([
                        DatePicker::make('dari_tanggal')
                            ->native(false)
                            ->label('Dari Tanggal'),
                        DatePicker::make('sampai_tanggal')
                            ->native(false)
                            ->label('Sampai Tanggal'),
                    ])
                    ->query(function (Builder $query, array $data): Builder {
                        return $query
                            ->when(
                                $data['dari_tanggal'],
                                fn (Builder $query, $date): Builder => $query->whereDate('tanggal_kunjungan', '>=', $date),
                            )
                            ->when(
                                $data['sampai_tanggal'],
                                fn (Builder $query, $date): Builder => $query->whereDate('tanggal_kunjungan', '<=', $date),
                            );
                    }),

                SelectFilter::make('bulan')
                    ->label('Bulan')
                    ->native(false)
                    ->options([
                        '1' => 'Januari',
                        '2' => 'Februari',
                        '3' => 'Maret',
                        '4' => 'April',
                        '5' => 'Mei',
                        '6' => 'Juni',
                        '7' => 'Juli',
                        '8' => 'Agustus',
                        '9' => 'September',
                        '10' => 'Oktober',
                        '11' => 'November',
                        '12' => 'Desember',
                    ])
                    ->query(function (Builder $query, array $data): Builder {
                        return $query->when(
                            $data['value'],
                            fn (Builder $query, $month): Builder => $query->whereMonth('tanggal_kunjungan', $month),
                        );
                    }),

                SelectFilter::make('tahun')
                    ->label('Tahun')
                    ->native(false)
                    ->options(function () {
                        $tahunSekarang = (int) date('Y');
                        $daftarTahun = [];
                        for ($i = $tahunSekarang; $i >= $tahunSekarang - 5; $i--) {
                            $daftarTahun[$i] = (string) $i;
                        }
                        return $daftarTahun;
                    })
                    ->query(function (Builder $query, array $data): Builder {
                        return $query->when(
                            $data['value'],
                            fn (Builder $query, $year): Builder => $query->whereYear('tanggal_kunjungan', $year),
                        );
                    }),
            ])
            ->recordActions([
                DeleteAction::make(),
                ViewAction::make(),
                EditAction::make(),
            ])
            ->headerActions([
                CreateAction::make()
                    ->label('Tambah Data Kunjungan')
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