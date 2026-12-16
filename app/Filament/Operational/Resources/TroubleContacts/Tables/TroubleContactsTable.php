<?php

namespace App\Filament\Operational\Resources\TroubleContacts\Tables;

use Filament\Actions\BulkActionGroup;
use Filament\Actions\CreateAction;
use Filament\Actions\DeleteAction;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;

class TroubleContactsTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->heading('Daftar Kontak Gangguan')
            ->description('Kelola nomor telepon, email, dan link portal eskalasi gangguan vendor.')
            ->headerActions([
                CreateAction::make()
                    ->label('Tambah Kontak Gangguan')
                    ->icon('heroicon-o-plus')
                    ->color('primary'),
            ])
            ->columns([
                TextColumn::make('category')
                    ->label('Kategori')
                    ->badge(),
                TextColumn::make('name')
                    ->label('Nama')
                    ->placeholder('-')
                    ->searchable(),
                TextColumn::make('contact_category')
                    ->label('Jabatan')
                    ->placeholder('-')
                    ->searchable(),
                TextColumn::make('group_name')
                    ->label('Nama Grup')
                    ->placeholder('-')
                    ->badge()
                    ->color('gray')
                    ->searchable(),
                TextColumn::make('phone')
                    ->label('Telepon')
                    ->state(fn ($record): string => match (true) {
                        \is_array($record->phone) => implode(', ', $record->phone),
                        \is_string($record->phone) => $record->phone,
                        default => '-',
                    }),
                TextColumn::make('email')
                    ->label('Email')
                    ->state(fn ($record): string => match (true) {
                        \is_array($record->email) => implode(', ', $record->email),
                        \is_string($record->email) => $record->email,
                        default => '-',
                    }),
                TextColumn::make('portal_link')
                    ->label('Link Portal')
                    ->state(fn ($record): string => match (true) {
                        \is_array($record->portal_link) => implode(', ', $record->portal_link),
                        \is_string($record->portal_link) => $record->portal_link,
                        default => '-',
                    }),
                TextColumn::make('updated_at')
                    ->label('Diperbarui')
                    ->dateTime('d M Y H:i')
                    ->sortable(),
            ])
            ->filters([
                //
            ])
            ->recordActions([
                EditAction::make(),
                DeleteAction::make(),
            ])
            ->toolbarActions([
                BulkActionGroup::make([
                    DeleteBulkAction::make(),
                ]),
            ]);
    }
}
