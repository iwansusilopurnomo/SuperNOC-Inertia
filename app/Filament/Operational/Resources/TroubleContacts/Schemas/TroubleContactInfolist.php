<?php

namespace App\Filament\Operational\Resources\TroubleContacts\Schemas;

use Filament\Infolists\Components\TextEntry;
use Filament\Schemas\Components\Grid;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;

class TroubleContactInfolist
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make('Informasi Kontak')
                    ->icon('tabler-phone')
                    ->schema([
                        Grid::make(2)
                            ->schema([
                                TextEntry::make('category')
                                    ->label('Kategori')
                                    ->badge(),
                                TextEntry::make('company')
                                    ->label('Perusahaan')
                                    ->placeholder('-'),
                                TextEntry::make('name')
                                    ->label('Nama')
                                    ->placeholder('-'),
                                TextEntry::make('contact_category')
                                    ->label('Jabatan')
                                    ->placeholder('-'),
                                TextEntry::make('group_name')
                                    ->label('Nama Grup')
                                    ->placeholder('-')
                                    ->badge()
                                    ->color('gray'),
                                TextEntry::make('phone_display')
                                    ->label('Nomor Telepon')
                                    ->placeholder('-'),
                                TextEntry::make('email_display')
                                    ->label('Email')
                                    ->placeholder('-'),
                                TextEntry::make('portal_link_display')
                                    ->label('Link Portal')
                                    ->placeholder('-'),
                                TextEntry::make('created_at')
                                    ->label('Dibuat')
                                    ->dateTime('d M Y H:i'),
                                TextEntry::make('updated_at')
                                    ->label('Diperbarui')
                                    ->dateTime('d M Y H:i'),
                            ]),
                    ]),
            ]);
    }
}
