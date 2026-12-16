<?php

namespace App\Filament\Resources\AuditLogs\Schemas;

use Filament\Infolists\Components\KeyValueEntry;
use Filament\Infolists\Components\TextEntry;
use Filament\Schemas\Components\Grid;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Support\Enums\FontFamily;
use Spatie\Activitylog\Models\Activity;

class AuditLogInfolist
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make('Informasi Aktivitas')
                    ->icon('heroicon-o-information-circle')
                    ->columnSpanFull()
                    ->schema([
                        Grid::make(3)
                            ->schema([
                                TextEntry::make('created_at')
                                    ->label('Waktu Aktivitas')
                                    ->dateTime('d F Y, H:i:s'),

                                TextEntry::make('causer.name')
                                    ->label('Dilakukan Oleh')
                                    ->placeholder('Sistem')
                                    ->icon('heroicon-m-user'),

                                TextEntry::make('causer.email')
                                    ->label('Email Pengguna')
                                    ->placeholder('-'),

                                TextEntry::make('description')
                                    ->label('Jenis Aksi')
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
                                    }),

                                TextEntry::make('subject_type')
                                    ->label('Modul / Model')
                                    ->formatStateUsing(fn (?string $state): string => $state ? class_basename($state) : '-'),

                                TextEntry::make('subject_id')
                                    ->label('ID Target')
                                    ->placeholder('-'),

                                TextEntry::make('log_name')
                                    ->label('Log Channel')
                                    ->badge()
                                    ->color('gray'),

                                TextEntry::make('event')
                                    ->label('Event')
                                    ->placeholder('-'),
                            ]),
                    ]),

                Section::make('Perubahan Data (Nilai Baru)')
                    ->icon('heroicon-o-document-check')
                    ->columnSpanFull()
                    ->schema([
                        KeyValueEntry::make('new_attributes')
                            ->label('Atribut Baru / Terkini')
                            ->keyLabel('Kolom / Field')
                            ->valueLabel('Nilai')
                            ->getStateUsing(fn (Activity $record): array => (array) ($record->properties?->get('attributes') ?? [])),
                    ]),

                Section::make('Data Sebelum Diubah (Nilai Lama)')
                    ->icon('heroicon-o-clock')
                    ->columnSpanFull()
                    ->visible(fn (Activity $record): bool => ! empty($record->properties?->get('old')))
                    ->schema([
                        KeyValueEntry::make('old_attributes')
                            ->label('Atribut Lama')
                            ->keyLabel('Kolom / Field')
                            ->valueLabel('Nilai Lama')
                            ->getStateUsing(fn (Activity $record): array => (array) ($record->properties?->get('old') ?? [])),
                    ]),

                Section::make('Data Mentah (JSON Payload)')
                    ->icon('heroicon-o-code-bracket')
                    ->columnSpanFull()
                    ->collapsible()
                    ->collapsed()
                    ->schema([
                        TextEntry::make('raw_properties')
                            ->label('Raw JSON')
                            ->fontFamily(FontFamily::Mono)
                            ->getStateUsing(fn (Activity $record): string => json_encode(
                                $record->properties?->toArray() ?? [],
                                JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE
                            )),
                    ]),
            ]);
    }
}
