<?php

namespace App\Filament\Operational\Resources\TroubleCompanies\Tables;

use App\Enums\Operational\TroubleCategory;
use App\Filament\Operational\Resources\TroubleCompanies\TroubleCompanyResource;
use Filament\Actions\Action;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\CreateAction;
use Filament\Actions\DeleteAction;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Actions\ViewAction;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;

class TroubleCompaniesTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->heading('Daftar Vendor & Prosedur Gangguan')
            ->description('Kelola daftar vendor dan mitra, kontak eskalasi, serta tahapan prosedur penanganan gangguan jaringan.')
            ->defaultSort('name')
            ->columns([
                TextColumn::make('category')
                    ->label('Kategori')
                    ->badge()
                    ->sortable()
                    ->searchable(),
                TextColumn::make('name')
                    ->label('Nama Vendor')
                    ->placeholder('-')
                    ->searchable()
                    ->sortable()
                    ->weight('bold'),
                TextColumn::make('group_name')
                    ->label('Nama Grup')
                    ->placeholder('-')
                    ->searchable()
                    ->sortable()
                    ->badge()
                    ->color('gray'),
                TextColumn::make('contacts_count')
                    ->label('Jumlah Kontak')
                    ->counts('contacts')
                    ->badge()
                    ->color('info')
                    ->sortable(),
                TextColumn::make('procedures_count')
                    ->label('Jumlah Prosedur')
                    ->counts('procedures')
                    ->badge()
                    ->color('warning')
                    ->sortable(),
                TextColumn::make('updated_at')
                    ->label('Terakhir Diperbarui')
                    ->dateTime('d M Y, H:i')
                    ->placeholder('-')
                    ->sortable()
                    ->toggleable(),
            ])
            ->filtersTriggerAction(
                fn (Action $action) => $action
                    ->icon('heroicon-o-funnel')
            )
            ->filters([
                SelectFilter::make('category')
                    ->label('Kategori Gangguan')
                    ->options(TroubleCategory::class)
                    ->native(false),
            ])
            ->headerActions([
                CreateAction::make()
                    ->label('Tambah Vendor Baru')
                    ->icon('heroicon-o-plus')
                    ->color('primary')
                    ->url(fn (): string => TroubleCompanyResource::getUrl('create')),
            ])
            ->recordActions([
                ViewAction::make(),
                EditAction::make(),
                DeleteAction::make(),
            ])
            ->toolbarActions([
                BulkActionGroup::make([
                    DeleteBulkAction::make(),
                ]),
            ])
            ->emptyStateHeading('Belum Ada Data Vendor')
            ->emptyStateDescription('Klik tombol "Tambah Vendor Baru" untuk menambahkan data vendor dan prosedur gangguan.')
            ->emptyStateIcon('heroicon-o-building-office-2')
            ->defaultPaginationPageOption(10)
            ->paginated([10, 25, 50, 100]);
    }
}
