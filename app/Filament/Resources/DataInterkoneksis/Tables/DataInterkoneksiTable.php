<?php

namespace App\Filament\Resources\DataInterkoneksis\Tables;

use Filament\Actions\Action;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\CreateAction;
use Filament\Actions\DeleteAction;
use Filament\Actions\ViewAction;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;

class DataInterkoneksiTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->heading('Data Interkoneksi')
            ->description('Daftar Data Interkoneksi di Data Center GMDP')
            ->defaultSort('created_at', 'desc')
            ->paginated([10, 25, 50, 200])
            ->defaultPaginationPageOption(10)
            ->filtersTriggerAction(
                fn (Action $action) => $action->icon('heroicon-o-funnel')
            )
            ->columns([
                TextColumn::make('label_interkoneksi')
                    ->label('Label')
                    ->searchable()
                    ->wrap()
                    ->sortable(),

                TextColumn::make('tenant_interkoneksi')
                    ->label('Nama Tenant')
                    ->searchable()
                    ->sortable(),

                TextColumn::make('dest_interkoneksi')
                    ->label('Nama Destinasi')
                    ->searchable(),

                TextColumn::make('arah_interkoneksi')
                    ->label('Tempat Interkoneksi')
                    ->badge()
                    ->color(fn ($state): string => match ($state) {
                        'otb'  => 'primary',
                        'rack' => 'warning',
                        'mmr'  => 'info',
                        default => 'gray',
                    })
                    ->formatStateUsing(fn ($state) => strtoupper($state ?? '')),

                TextColumn::make('tujuanOTB.nama_otb')
                    ->label('Perangkat Interkoneksi')
                    ->searchable()
                    ->sortable(),

                TextColumn::make('port_otb')
                    ->label('Port OTB')
                    ->searchable(),

                TextColumn::make('port_mmr')
                    ->label('Port MMR')
                    ->searchable(),

                TextColumn::make('port_switch')
                    ->label('Port Switch')
                    ->searchable()
                    ->toggleable(isToggledHiddenByDefault: true),

                TextColumn::make('kapasitas_interkoneksi')
                    ->label('Kapasitas')
                    ->searchable()
                    ->toggleable(isToggledHiddenByDefault: true),

                TextColumn::make('status_interkoneksi')
                    ->label('Status')
                    ->badge()
                    ->icon(fn (string $state): string => match ($state) {
                    'Progress' => 'heroicon-m-clock',
                    'Aktif' => 'heroicon-m-check-circle',
                    'Dismantle' => 'heroicon-m-x-mark',
                    default => 'heroicon-m-question-mark-circle',
                    })
                    ->color(fn ($state): string => match ($state) {
                        'Aktif'   => 'success',
                        'Dismantle' => 'danger',
                        'Progress' => 'warning',
                        default    => 'gray',
                    }),

                TextColumn::make('keterangan_interkoneksi')
                    ->label('Keterangan')
                    ->limit(40)
                    ->wrap()
                    ->toggleable(isToggledHiddenByDefault: true),
            ])
            ->filters([
                SelectFilter::make('arah_interkoneksi')
                    ->label('Arah Interkoneksi')
                    ->native(false)
                    ->options([
                        'rack' => 'Rack',
                        'otb'  => 'OTB',
                        'mmr'  => 'MMR',
                    ]),

                SelectFilter::make('tujuan_interkoneksi')
                    ->label('Tujuan OTB')
                    ->relationship('tujuanOTB', 'nama_otb')
                    ->searchable()
                    ->preload(),

                SelectFilter::make('status_interkoneksi')
                    ->label('Status')
                    ->native(false)
                    ->options([
                        'Aktif'   => 'Aktif',
                        'Dismantle' => 'Dismantle',
                        'Progress' => 'Progress',
                    ]),
            ])
            ->recordActions([
                ViewAction::make(),
                EditAction::make(),
                DeleteAction::make(),
            ])
            ->headerActions([
                CreateAction::make()
                    ->label('Tambah Interkoneksi')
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
