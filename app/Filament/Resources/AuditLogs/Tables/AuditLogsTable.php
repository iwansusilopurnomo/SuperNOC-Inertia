<?php

namespace App\Filament\Resources\AuditLogs\Tables;

use Filament\Actions\Action;
use Filament\Actions\ViewAction;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Spatie\Activitylog\Models\Activity;

class AuditLogsTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->heading('Daftar Audit Log')
            ->description('Riwayat aktivitas perubahan data, pencatatan transaksi, dan audit trail pengguna sistem.')
            ->defaultSort('created_at', 'desc')
            ->columns([
                TextColumn::make('created_at')
                    ->label('Waktu')
                    ->dateTime('d M Y, H:i:s')
                    ->sortable()
                    ->searchable(),

                TextColumn::make('causer.name')
                    ->label('Pengguna')
                    ->placeholder('Sistem')
                    ->icon('heroicon-m-user')
                    ->sortable()
                    ->searchable(),

                TextColumn::make('description')
                    ->label('Aksi')
                    ->badge()
                    ->formatStateUsing(fn (?string $state): string => match (strtolower($state ?? '')) {
                        'created' => 'Dibuat',
                        'updated' => 'Diperbarui',
                        'deleted' => 'Dihapus',
                        default => ucfirst($state ?? '-'),
                    })
                    ->color(fn (?string $state): string => match (strtolower($state ?? '')) {
                        'created' => 'success',
                        'updated' => 'warning',
                        'deleted' => 'danger',
                        default => 'info',
                    })
                    ->sortable()
                    ->searchable(),

                TextColumn::make('subject_type')
                    ->label('Modul / Model')
                    ->formatStateUsing(fn (?string $state): string => $state ? class_basename($state) : '-')
                    ->badge()
                    ->color('gray')
                    ->sortable()
                    ->searchable(),

                TextColumn::make('target_record')
                    ->label('Target Record')
                    ->getStateUsing(function (Activity $record): string {
                        $subject = $record->subject;
                        if ($subject && isset($subject->name)) {
                            return (string) $subject->name;
                        }

                        $attributes = $record->properties?->get('attributes');
                        if (is_array($attributes) && isset($attributes['name'])) {
                            return (string) $attributes['name'];
                        }

                        if ($record->subject_id) {
                            return '#' . substr((string) $record->subject_id, 0, 8);
                        }

                        return '-';
                    })
                    ->placeholder('-'),

                TextColumn::make('log_name')
                    ->label('Log Channel')
                    ->badge()
                    ->color('gray')
                    ->toggleable(isToggledHiddenByDefault: true),
            ])
            ->filtersTriggerAction(
                fn (Action $action) => $action
                    ->icon('heroicon-o-funnel')
            )
            ->filters([
                SelectFilter::make('description')
                    ->label('Jenis Aksi')
                    ->options([
                        'created' => 'Dibuat',
                        'updated' => 'Diperbarui',
                        'deleted' => 'Dihapus',
                    ]),

                SelectFilter::make('subject_type')
                    ->label('Modul / Model')
                    ->options(function (): array {
                        return Activity::query()
                            ->distinct()
                            ->whereNotNull('subject_type')
                            ->pluck('subject_type')
                            ->mapWithKeys(fn (string $type) => [$type => class_basename($type)])
                            ->toArray();
                    }),
            ])
            ->recordActions([
                ViewAction::make(),
            ])
            ->emptyStateHeading('Belum Ada Log Aktivitas')
            ->emptyStateDescription('Semua aktivitas perubahan data sistem akan tercatat secara otomatis di sini.')
            ->emptyStateIcon('heroicon-o-clock')
            ->defaultPaginationPageOption(15)
            ->paginated([15, 25, 50, 100]);
    }
}
