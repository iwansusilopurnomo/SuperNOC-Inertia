<?php

namespace App\Filament\Operational\Resources\TroubleCompanies\Schemas;

use App\Enums\Operational\TroubleCategory;
use App\Models\Operational\TroubleCompany;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TagsInput;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Components\Fieldset;
use Filament\Schemas\Components\Grid;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Wizard;
use Filament\Schemas\Components\Wizard\Step;
use Filament\Schemas\Schema;
use Illuminate\Validation\Rules\Unique;

class TroubleCompanyForm
{
    public static function configure(Schema $schema, bool $withProcedures = true): Schema
    {
        return $schema
            ->columns(1)
            ->schema([
                self::companySection(),
                self::contactsSection(),
                ...($withProcedures ? [self::proceduresSection()] : []),
            ]);
    }

    public static function createSchema(Schema $schema): Schema
    {
        return $schema
            ->components([
                Wizard::make([
                    Step::make('Informasi Perusahaan')
                        ->icon('tabler-building')
                        ->schema([self::companySection()]),
                    Step::make('Kontak')
                        ->icon('tabler-phone')
                        ->schema([self::contactsSection()]),
                    Step::make('Prosedur')
                        ->icon('tabler-list-check')
                        ->schema([self::proceduresSection()]),
                ])
                    ->contained(false)
                    ->columnSpanFull(),
            ])
            ->columns(1);
    }

    public static function companySection(): Section
    {
        return Section::make('Informasi Perusahaan')
            ->description('Tentukan kategori dan nama perusahaan gangguan')
            ->icon('tabler-building')
            ->columns([
                'sm' => 2,
                'lg' => 2,
            ])
            ->schema([
                Select::make('category')
                    ->label('Kategori')
                    ->options(TroubleCategory::class)
                    ->required()
                    ->native(false)
                    ->live()
                    ->placeholder('Pilih kategori gangguan'),
                TextInput::make('name')
                    ->label('Nama Perusahaan')
                    ->required()
                    ->maxLength(255)
                    ->placeholder('contoh: Telkom, Indosat')
                    ->unique(
                        ignoreRecord: true,
                        modifyRuleUsing: fn (Unique $rule, $get) => $rule->where('category', $get('category')),
                    ),
            ]);
    }

    public static function contactsSection(): Section
    {
        return Section::make('Kontak')
            ->description('Opsional — boleh lebih dari satu, isi nama & jabatan bila ada')
            ->icon('tabler-phone')
            ->schema([
                TextInput::make('group_name')
                    ->label('Nama Grup')
                    ->placeholder('Contoh: WA Group NOC Telkom / Telegram Support')
                    ->maxLength(255),
                self::contactRepeater('phone', 'Nomor HP'),
                self::contactRepeater('email', 'Email'),
                self::contactRepeater('portal', 'Link Portal'),
            ]);
    }

    private static function contactRepeater(string $type, string $label): Fieldset
    {
        $value = match ($type) {
            'phone' => TextInput::make('value')
                ->label('Nomor HP')
                ->tel()
                ->placeholder('Contoh: 08123456789'),
            'email' => TextInput::make('value')
                ->label('Email')
                ->email()
                ->placeholder('Contoh: support@example.com'),
            default => TextInput::make('value')
                ->label('Link Portal')
                ->url()
                ->placeholder('Contoh: https://portal.example.com'),
        };

        return Fieldset::make($label)
            ->schema([
                Repeater::make("{$type}_items")
                    ->label($label)
                    ->hiddenLabel()
                    ->addActionLabel("Tambah {$label}")
                    ->afterStateHydrated(function (Repeater $component, ?TroubleCompany $record) use ($type): void {
                        $component->state($record?->contactsInput($type) ?? []);
                    })
                    ->schema([
                        Grid::make([
                            'default' => 1,
                            'sm' => 3,
                        ])->schema([
                            $value->required(),
                            TextInput::make('name')
                                ->label('Nama')
                                ->placeholder('Contoh: Budi'),
                            TextInput::make('title')
                                ->label('Jabatan')
                                ->placeholder('Contoh: Sales / NOC'),
                        ]),
                    ]),
            ]);
    }

    public static function proceduresSection(): Section
    {
        return Section::make('Prosedur')
            ->description('Langkah penanganan gangguan — geser kartu untuk mengatur urutan')
            ->icon('tabler-list-check')
            ->schema([
                Repeater::make('procedures')
                    ->label('Prosedur')
                    ->relationship('procedures')
                    ->orderColumn('sort_order')
                    ->reorderable()
                    ->itemLabel(fn (?array $state): ?string => $state['title'] ?? null)
                    ->collapsible()
                    ->columns(1)
                    ->schema([
                        TextInput::make('title')
                            ->label('Judul Prosedur')
                            ->required()
                            ->maxLength(255),
                        Textarea::make('description')
                            ->label('Deskripsi')
                            ->rows(4)
                            ->columnSpanFull(),
                        FileUpload::make('image_path')
                            ->label('Gambar')
                            ->image()
                            ->imageEditor()
                            ->disk('public')
                            ->directory('trouble-procedures')
                            ->columnSpanFull(),
                    ]),
            ]);
    }

    /**
     * Normalize repeater state [{"value":"x"}] or flat ["x"] to flat array for TagsInput.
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
