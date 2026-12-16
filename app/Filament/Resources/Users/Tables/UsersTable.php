<?php

namespace App\Filament\Resources\Users\Tables;

use Filament\Actions\Action;
use Filament\Actions\CreateAction;
use Filament\Actions\DeleteAction;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;

class UsersTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->heading('Daftar Pengguna Sistem')
            ->description('Kelola akun pengguna, peran, dan status aktif di dalam sistem.')
            ->columns([
                TextColumn::make('name')->label('Nama Lengkap')->placeholder('-')->searchable()->sortable(),
                TextColumn::make('email')->label('Alamat Email')->placeholder('-')->searchable()->sortable(),

                TextColumn::make('department')->label('Departemen')->placeholder('-')->searchable()->sortable(),
                TextColumn::make('roles')
                    ->label('Roles/Hak Akses')
                    ->searchable()
                    ->sortable()
                    ->getStateUsing(fn ($record) => $record->getRoleNames()->map(fn ($name) => str($name)->replace('_', ' ')->title())->join(', '))
                    ->badge()
                    ->color('info'),
                TextColumn::make('last_login_at')->label('Terakhir Login')->placeholder('-')->searchable()->sortable(),
            ])
            ->headerActions([
                CreateAction::make()
                    ->label('Tambah Pengguna Baru')
                    ->icon('heroicon-o-plus')
                    ->color('primary'),
            ])
            ->filters([
                //
            ])
            ->recordActions([
                EditAction::make(),
                DeleteAction::make(),
                Action::make('toggleActive')
                    ->label(fn ($record) => $record->is_active ? 'Nonaktifkan' : 'Aktifkan')
                    ->icon(fn ($record) => $record->is_active ? 'heroicon-o-x-mark' : 'heroicon-o-check')
                    ->color(fn ($record) => $record->is_active ? 'warning' : 'success')
                    ->action(function ($record) {
                        $record->is_active = ! $record->is_active;
                        $record->save();
                    }),
            ])
            ->toolbarActions([
                DeleteBulkAction::make(),
            ]);
    }
}
