<?php

namespace App\Filament\Resources\DataOTBS\Tables;

use App\Models\DataOTB;
use Filament\Actions\Action;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\CreateAction;
use Filament\Actions\DeleteAction;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;

class DataOTBSTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->heading('Data OTB')
            ->description('Daftar Data OTB di Data Center GMDP')
            ->defaultSort('created_at', 'desc')
            ->paginated([10, 25, 50, 200])
            ->defaultPaginationPageOption(10)
            ->filtersTriggerAction(
                fn (Action $action) => $action->icon('heroicon-o-funnel')
            )
            ->columns([
                TextColumn::make('nama_rack')
                    ->label('Nama Rack')
                    ->searchable()
                    ->sortable(),

                TextColumn::make('nama_otb')
                    ->label('Nama OTB')
                    ->searchable()
                    ->sortable(),

                TextColumn::make('kapasitas_otb')
                    ->label('Kapasitas')
                    ->sortable(),

                TextColumn::make('terpakai_otb')
                    ->label('Terpakai')
                    ->sortable(),

                TextColumn::make('sisa_otb')
                    ->label('Sisa')
                    ->sortable()
                    ->badge()
                    ->color(fn ($state): string => match (true) {
                        (int) $state <= 0 => 'danger',
                        (int) $state <= 4 => 'warning',
                        default => 'success',
                    }),

                TextColumn::make('kabel_otb')
                    ->label('Kabel OTB')
                    ->toggleable(isToggledHiddenByDefault: true)
                    ->searchable(),

                TextColumn::make('lokasi_otb')
                    ->label('Lokasi')
                    ->searchable(),

                TextColumn::make('vendor_perangkat')
                    ->label('Vendor')
                    ->toggleable(isToggledHiddenByDefault: true)
                    ->searchable(),

                TextColumn::make('jenis_perangkat')
                    ->label('Jenis')
                    ->searchable()
                    ->badge(),

                TextColumn::make('tipe_perangkat')
                    ->label('Tipe')
                    ->searchable()
                    ->wrap(),

                TextColumn::make('sn_perangkat')
                    ->label('Serial Number')
                    ->toggleable(isToggledHiddenByDefault: true)
                    ->searchable(),

                TextColumn::make('tanggal_perangkat')
                    ->label('Tanggal')
                    ->toggleable(isToggledHiddenByDefault: true)
                    ->date('d/m/Y')
                    ->sortable(),
            ])
            ->filters([
                SelectFilter::make('nama_rack')
                    ->label('Nama Rack')
                    ->native(false)
                    ->options(fn () => DataOTB::query()->distinct('nama_rack')->orderBy('nama_rack')->pluck('nama_rack', 'nama_rack')->toArray()),

                SelectFilter::make('jenis_perangkat')
                    ->label('Jenis Perangkat')
                    ->native(false)
                    ->options(fn () => DataOTB::query()->distinct('jenis_perangkat')->orderBy('jenis_perangkat')->pluck('jenis_perangkat', 'jenis_perangkat')->toArray()),

                SelectFilter::make('lokasi_otb')
                    ->label('Lokasi OTB')
                    ->native(false)
                    ->options(fn () => DataOTB::query()->distinct('lokasi_otb')->orderBy('lokasi_otb')->pluck('lokasi_otb', 'lokasi_otb')->toArray()),
            ])
            ->recordActions([
                EditAction::make(),
                DeleteAction::make(),
            ])
            ->headerActions([
                CreateAction::make()
                    ->label('Tambah Data OTB')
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
