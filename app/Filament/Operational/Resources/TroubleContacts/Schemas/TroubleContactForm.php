<?php

namespace App\Filament\Operational\Resources\TroubleContacts\Schemas;

use App\Enums\Operational\TroubleCategory;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TagsInput;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Components\Group;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Utilities\Set;
use Filament\Schemas\Schema;

class TroubleContactForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->columns(1)
            ->schema([
                Section::make()
                    ->icon('tabler-settings')
                    ->columns([
                        'sm' => 1,
                        'lg' => 2,
                    ])
                    ->schema([
                        Group::make([
                            Select::make('category')
                                ->label('Kategori Gangguan')
                                ->options(TroubleCategory::class)
                                ->required()
                                ->native(false),
                            TextInput::make('company')
                                ->label('Nama Perusahaan')
                                ->placeholder('contoh: Telkom, Indosat')
                                ->maxLength(255),
                            TextInput::make('name')
                                ->label('Nama')
                                ->placeholder('contoh: Budi')
                                ->maxLength(255),
                            TextInput::make('contact_category')
                                ->label('Jabatan')
                                ->placeholder('contoh: Sales / NOC')
                                ->maxLength(255),
                            TextInput::make('group_name')
                                ->label('Nama Grup')
                                ->placeholder('contoh: NOC Tier 1 / WA Support')
                                ->maxLength(255),
                        ])->columnSpan(1),
                        Section::make('Jenis Kontak')
                            ->description('Aktifkan jenis kontak yang diperlukan')
                            ->icon('tabler-toggle-left')
                            ->columns(3)
                            ->schema([
                                Toggle::make('has_phone')
                                    ->label('Nomor HP')
                                    ->default(fn ($record) => ! empty($record?->phone))
                                    ->live()
                                    ->dehydrated(false),
                                Toggle::make('has_email')
                                    ->label('Email')
                                    ->default(fn ($record) => ! empty($record?->email))
                                    ->live()
                                    ->dehydrated(false),
                                Toggle::make('has_portal')
                                    ->label('Portal')
                                    ->default(fn ($record) => ! empty($record?->portal_link))
                                    ->live()
                                    ->dehydrated(false),
                            ]),
                    ]),

                TagsInput::make('phone')
                    ->label('Nomor Telepon')
                    ->placeholder('08xx xxxx xxxx — tekan Enter untuk menambah')
                    ->separator(',')
                    ->afterStateHydrated(fn ($state, Set $set) => $set('phone', self::normalizeToArray($state)))
                    ->visible(fn ($get): bool => (bool) $get('has_phone')),

                TagsInput::make('email')
                    ->label('Email')
                    ->placeholder('email@example.com — tekan Enter untuk menambah')
                    ->separator(',')
                    ->afterStateHydrated(fn ($state, Set $set) => $set('email', self::normalizeToArray($state)))
                    ->visible(fn ($get): bool => (bool) $get('has_email')),

                TagsInput::make('portal_link')
                    ->label('Link Portal')
                    ->placeholder('https://... — tekan Enter untuk menambah')
                    ->separator(',')
                    ->afterStateHydrated(fn ($state, Set $set) => $set('portal_link', self::normalizeToArray($state)))
                    ->visible(fn ($get): bool => (bool) $get('has_portal')),
            ]);
    }

    /**
     * Normalize repeater format [{"value":"x"}] or flat ["x"] to flat array for TagsInput.
     */
    private static function normalizeToArray(mixed $state): array
    {
        if (! \is_array($state)) {
            return [];
        }

        return array_map(
            fn ($item) => \is_array($item) ? ($item['value'] ?? '') : (string) $item,
            $state,
        );
    }
}
