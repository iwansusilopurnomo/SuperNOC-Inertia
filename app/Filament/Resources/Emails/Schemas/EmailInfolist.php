<?php

namespace App\Filament\Resources\Emails\Schemas;

use Filament\Infolists\Components\ImageEntry;
use Filament\Infolists\Components\TextEntry;
use Filament\Schemas\Components\Grid;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;

class EmailInfolist
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make('Informasi Metro & Pelanggan')
                    ->icon('heroicon-o-signal')
                    ->schema([
                        Grid::make(3)
                            ->schema([
                                TextEntry::make('nama_metro')
                                    ->label('Nama Metro')
                                    ->badge()
                                    ->color('primary'),
                                TextEntry::make('id_metro')
                                    ->label('ID Metro')
                                    ->copyable()
                                    ->placeholder('-'),
                                TextEntry::make('nama_pelanggan')
                                    ->label('Nama Pelanggan')
                                    ->placeholder('-'),
                            ]),
                    ])
                    ->columnSpanFull(),

                Section::make('Detail Penerima & Status')
                    ->icon('heroicon-o-envelope')
                    ->schema([
                        Grid::make(3)
                            ->schema([
                                TextEntry::make('email_penerima')
                                    ->label('Email Penerima')
                                    ->copyable(),
                                TextEntry::make('cc_email')
                                    ->label('CC Email')
                                    ->badge()
                                    ->placeholder('Tidak ada CC'),
                                TextEntry::make('status')
                                    ->label('Status')
                                    ->badge()
                                    ->color(fn (string $state): string => match ($state) {
                                        'sent' => 'success',
                                        default => 'warning',
                                    })
                                    ->formatStateUsing(fn (string $state): string => match ($state) {
                                        'sent' => 'Terkirim',
                                        default => 'Draft',
                                    }),
                            ]),
                    ])
                    ->columnSpanFull(),

                Section::make('Isi Email')
                    ->icon('heroicon-o-document-text')
                    ->schema([
                        TextEntry::make('judul_email')
                            ->label('Subjek / Judul Email')
                            ->weight('bold')
                            ->columnSpanFull(),
                        TextEntry::make('deskripsi_email')
                            ->label('Isi Pesan')
                            ->html()
                            ->columnSpanFull(),
                    ])
                    ->columnSpanFull(),

                Section::make('Tanda Tangan Pengirim')
                    ->icon('heroicon-o-pencil-square')
                    ->visible(fn ($record) => filled($record?->signature))
                    ->schema([
                        ImageEntry::make('signature')
                            ->label('Paraf / Tanda Tangan')
                            ->columnSpanFull(),
                    ])
                    ->columnSpanFull(),
            ]);
    }
}

