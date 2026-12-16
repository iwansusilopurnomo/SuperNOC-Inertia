<?php

namespace App\Filament\Operational\Resources\TroubleCompanies\Schemas;

use App\Filament\Operational\Resources\TroubleCompanies\TroubleCompanyResource;
use App\Models\Operational\TroubleCompany;
use App\Models\Operational\TroubleContact;
use Filament\Actions\EditAction;
use Filament\Infolists\Components\RepeatableEntry;
use Filament\Infolists\Components\TextEntry;
use Filament\Schemas\Components\Grid;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;

class TroubleCompanyInfolist
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make('Informasi Perusahaan & Kontak')
                    ->icon('tabler-building')
                    ->columnSpanFull()
                    ->headerActions([
                        EditAction::make()
                            ->label('Update Data')
                            ->icon('tabler-pencil')
                            ->url(fn (TroubleCompany $record) => TroubleCompanyResource::getUrl('edit', ['record' => $record])),
                    ])
                    ->schema([
                        Grid::make(3)
                            ->schema([
                                TextEntry::make('category')
                                    ->label('Kategori')
                                    ->badge(),
                                TextEntry::make('name')
                                    ->label('Nama Perusahaan'),
                                TextEntry::make('group_name')
                                    ->label('Nama Grup')
                                    ->placeholder('-')
                                    ->badge()
                                    ->color('info'),
                            ]),
                        RepeatableEntry::make('contacts')
                            ->label('Kontak')
                            ->columnSpanFull()
                            ->schema([
                                TextEntry::make('name')->label('Nama')->placeholder('-'),
                                TextEntry::make('contact_category')->label('Jabatan')->placeholder('-'),
                                TextEntry::make('phone')
                                    ->label('Nomor HP')
                                    ->state(fn (TroubleContact $record): string => $record->phone_display),
                                TextEntry::make('email')
                                    ->label('Email')
                                    ->state(fn (TroubleContact $record): string => $record->email_display)
                                    ->visible(fn (TroubleContact $record) => $record->email_display !== '-'),
                                TextEntry::make('portal_link')
                                    ->label('Link Portal')
                                    ->state(fn (TroubleContact $record): string => $record->portal_link_display)
                                    ->url(fn (TroubleContact $record) => $record->portal_link_display !== '-' ? $record->portal_link_display : null, true)
                                    ->visible(fn (TroubleContact $record) => $record->portal_link_display !== '-'),
                            ])
                            ->columns([
                                'default' => 1,
                                'sm' => 2,
                                'lg' => 3,
                            ]),
                    ]),
            ]);
    }
}
