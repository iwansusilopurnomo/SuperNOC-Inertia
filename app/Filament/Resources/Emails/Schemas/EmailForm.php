<?php

namespace App\Filament\Resources\Emails\Schemas;

use App\Models\DaftarMetro;
use App\Models\Email;
use Filament\Actions\Action;
use Filament\Forms\Components\Hidden;
use Filament\Forms\Components\RichEditor;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TagsInput;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Components\Grid;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Components\Utilities\Set;
use Filament\Schemas\Schema;
use Saade\FilamentAutograph\Forms\Components\SignaturePad;

class EmailForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make('Informasi Metro & Pelanggan')
                    ->description('Pilih vendor metro dan ID Metro terkait pelanggan.')
                    ->icon('heroicon-o-signal')
                    ->collapsible()
                    ->schema([
                        Grid::make(3)
                            ->schema([
                                Select::make('nama_metro')
                                    ->label('Nama Metro')
                                    ->placeholder('Pilih nama metro...')
                                    ->options(function () {
                                        $defaults = [
                                            'FiberStar' => 'FiberStar',
                                            'ICON+' => 'ICON+',
                                        ];

                                        $fromDaftarMetro = DaftarMetro::query()
                                            ->whereNotNull('nama_metro')
                                            ->where('nama_metro', '!=', '')
                                            ->distinct()
                                            ->pluck('nama_metro', 'nama_metro')
                                            ->toArray();

                                        $fromEmails = Email::query()
                                            ->whereNotNull('nama_metro')
                                            ->where('nama_metro', '!=', '')
                                            ->distinct()
                                            ->pluck('nama_metro', 'nama_metro')
                                            ->toArray();

                                        return array_merge($defaults, $fromDaftarMetro, $fromEmails);
                                    })
                                    ->searchable()
                                    ->required()
                                    ->createOptionForm([
                                        TextInput::make('nama_metro')
                                            ->label('Nama Metro Baru')
                                            ->placeholder('Contoh: Lintasarta, Moratelindo, Telkom, dll.')
                                            ->required(),
                                    ])
                                    ->createOptionUsing(fn (array $data): string => trim($data['nama_metro']))
                                    ->live(),

                                Select::make('id_metro')
                                    ->label('ID Metro')
                                    ->placeholder('Pilih ID Metro & Nama Pelanggan...')
                                    ->searchable()
                                    ->required()
                                    ->options(function (Get $get) {
                                        $namaMetro = $get('nama_metro');
                                        $query = DaftarMetro::query();

                                        if (filled($namaMetro)) {
                                            $matchedQuery = (clone $query)->where('nama_metro', 'like', "%{$namaMetro}%");
                                            if ($matchedQuery->exists()) {
                                                $query = $matchedQuery;
                                            }
                                        }

                                        return $query->get()->mapWithKeys(function ($metro) {
                                            $key = filled($metro->id_metro) ? $metro->id_metro : "METRO-{$metro->id}";
                                            $idDisplay = filled($metro->id_metro) ? $metro->id_metro : "-";
                                            $label = "{$idDisplay} — {$metro->nama_pelanggan}" . (filled($metro->nama_metro) ? " ({$metro->nama_metro})" : '');
                                            return [$key => $label];
                                        })->toArray();
                                    })
                                    ->getSearchResultsUsing(function (string $search, Get $get) {
                                        $namaMetro = $get('nama_metro');
                                        $query = DaftarMetro::query()
                                            ->where(function ($q) use ($search) {
                                                $q->where('id_metro', 'like', "%{$search}%")
                                                  ->orWhere('nama_pelanggan', 'like', "%{$search}%")
                                                  ->orWhere('nama_metro', 'like', "%{$search}%");
                                            });

                                        if (filled($namaMetro)) {
                                            $matched = (clone $query)->where('nama_metro', 'like', "%{$namaMetro}%");
                                            if ($matched->exists()) {
                                                $query = $matched;
                                            }
                                        }

                                        return $query->get()->mapWithKeys(function ($metro) {
                                            $key = filled($metro->id_metro) ? $metro->id_metro : "METRO-{$metro->id}";
                                            $idDisplay = filled($metro->id_metro) ? $metro->id_metro : "-";
                                            $label = "{$idDisplay} — {$metro->nama_pelanggan}" . (filled($metro->nama_metro) ? " ({$metro->nama_metro})" : '');
                                            return [$key => $label];
                                        })->toArray();
                                    })
                                    ->getOptionLabelUsing(function ($value) {
                                        $metro = DaftarMetro::where('id_metro', $value)->first();
                                        if (! $metro && str_starts_with((string)$value, 'METRO-')) {
                                            $id = (int) str_replace('METRO-', '', (string)$value);
                                            $metro = DaftarMetro::find($id);
                                        }

                                        if ($metro) {
                                            $idDisplay = filled($metro->id_metro) ? $metro->id_metro : "-";
                                            return "{$idDisplay} — {$metro->nama_pelanggan}" . (filled($metro->nama_metro) ? " ({$metro->nama_metro})" : '');
                                        }

                                        return $value;
                                    })
                                    ->createOptionForm([
                                        TextInput::make('id_metro')
                                            ->label('ID Metro Baru')
                                            ->placeholder('Masukkan ID Metro baru...')
                                            ->required(),
                                        TextInput::make('nama_pelanggan')
                                            ->label('Nama Pelanggan (Opsional)')
                                            ->placeholder('Masukkan nama pelanggan...'),
                                    ])
                                    ->createOptionUsing(function (array $data, Set $set): string {
                                        if (filled($data['nama_pelanggan'] ?? null)) {
                                            $set('nama_pelanggan', $data['nama_pelanggan']);
                                        }
                                        return trim($data['id_metro']);
                                    })
                                    ->live()
                                    ->afterStateUpdated(function ($state, Set $set, Get $get) {
                                        if (! $state) {
                                            return;
                                        }

                                        $metro = DaftarMetro::where('id_metro', $state)->first();
                                        if (! $metro && str_starts_with((string)$state, 'METRO-')) {
                                            $id = (int) str_replace('METRO-', '', (string)$state);
                                            $metro = DaftarMetro::find($id);
                                        }

                                        if ($metro) {
                                            $set('nama_pelanggan', $metro->nama_pelanggan);
                                            $set('daftar_metro_id', $metro->id);

                                            if (empty($get('nama_metro')) && filled($metro->nama_metro)) {
                                                $set('nama_metro', $metro->nama_metro);
                                            }
                                        }
                                    }),

                                TextInput::make('nama_pelanggan')
                                    ->label('Nama Pelanggan')
                                    ->placeholder('Otomatis terisi dari ID Metro')
                                    ->readOnly()
                                    ->dehydrated(),

                                Hidden::make('daftar_metro_id'),
                            ]),
                    ])
                    ->columnSpanFull(),

                Section::make('Alamat Email Penerima & CC')
                    ->description('Masukkan email tujuan dan CC email. Riwayat sebelumnya akan muncul otomatis.')
                    ->icon('heroicon-o-envelope')
                    ->collapsible()
                    ->schema([
                        Grid::make(2)
                            ->schema([
                                TextInput::make('email_penerima')
                                    ->label('Email Penerima')
                                    ->placeholder('Contoh: noc@fiberstar.co.id')
                                    ->email()
                                    ->required()
                                    ->datalist(function () {
                                        return Email::query()
                                            ->whereNotNull('email_penerima')
                                            ->where('email_penerima', '!=', '')
                                            ->distinct()
                                            ->pluck('email_penerima')
                                            ->toArray();
                                    })
                                    ->suffixAction(
                                        Action::make('selectHistoryRecipient')
                                            ->icon('heroicon-m-clock')
                                            ->tooltip('Pilih dari riwayat email penerima')
                                            ->form([
                                                Select::make('selected_email')
                                                    ->label('Riwayat Email Penerima')
                                                    ->placeholder('Pilih email terdahulu...')
                                                    ->options(function () {
                                                        return Email::query()
                                                            ->whereNotNull('email_penerima')
                                                            ->where('email_penerima', '!=', '')
                                                            ->distinct()
                                                            ->pluck('email_penerima', 'email_penerima')
                                                            ->toArray();
                                                    })
                                                    ->searchable()
                                                    ->required(),
                                            ])
                                            ->action(function (array $data, Set $set) {
                                                if (filled($data['selected_email'] ?? null)) {
                                                    $set('email_penerima', $data['selected_email']);
                                                }
                                            })
                                    ),

                                TagsInput::make('cc_email')
                                    ->label('CC Email')
                                    ->placeholder('Ketik email CC lalu tekan Enter...')
                                    ->suggestions(function () {
                                        $records = Email::query()
                                            ->whereNotNull('cc_email')
                                            ->pluck('cc_email')
                                            ->toArray();

                                        $emails = [];
                                        foreach ($records as $item) {
                                            if (is_array($item)) {
                                                $emails = array_merge($emails, $item);
                                            } elseif (is_string($item)) {
                                                $decoded = json_decode($item, true);
                                                if (is_array($decoded)) {
                                                    $emails = array_merge($emails, $decoded);
                                                } elseif (filled($item)) {
                                                    $emails[] = $item;
                                                }
                                            }
                                        }

                                        return array_values(array_unique(array_filter($emails)));
                                    })
                                    ->nestedRecursiveRules([
                                        'email',
                                    ]),
                            ]),
                    ])
                    ->columnSpanFull(),

                Section::make('Konten & Detail Email')
                    ->description('Tuliskan subjek dan pesan email. Mendukung input gambar dan signature.')
                    ->icon('heroicon-o-document-text')
                    ->collapsible()
                    ->schema([
                        TextInput::make('judul_email')
                            ->label('Judul Email (Subjek)')
                            ->placeholder('Contoh: [Trouble Ticket] Gangguan Link Metro FiberStar - PT ABC')
                            ->required()
                            ->columnSpanFull()
                            ->suffixAction(
                                Action::make('generateSubject')
                                    ->icon('heroicon-m-sparkles')
                                    ->tooltip('Generate format subjek otomatis')
                                    ->action(function (Get $get, Set $set) {
                                        $metro = $get('nama_metro') ?: 'Metro';
                                        $idMetro = $get('id_metro') ?: '-';
                                        $pelanggan = $get('nama_pelanggan') ? " ({$get('nama_pelanggan')})" : '';
                                        $set('judul_email', "[Laporan Gangguan] Link {$metro} - ID: {$idMetro}{$pelanggan}");
                                    })
                            ),

                        RichEditor::make('deskripsi_email')
                            ->label('Deskripsi Email')
                            ->placeholder('Tuliskan detail laporan, keterangan kendala, atau pesan email di sini... Anda juga dapat mengunggah atau menempel gambar langsung.')
                            ->fileAttachmentsDisk('public')
                            ->fileAttachmentsDirectory('emails/attachments')
                            ->fileAttachmentsVisibility('public')
                            ->toolbarButtons([
                                'attachFiles',
                                'bold',
                                'italic',
                                'underline',
                                'strike',
                                'h2',
                                'h3',
                                'alignStart',
                                'alignCenter',
                                'alignEnd',
                                'blockquote',
                                'codeBlock',
                                'bulletList',
                                'orderedList',
                                'table',
                                'link',
                                'undo',
                                'redo',
                            ])
                            ->columnSpanFull()
                            ->hintAction(
                                Action::make('insertSignature')
                                    ->label('Sisipkan Template Signature')
                                    ->icon('heroicon-m-pencil-square')
                                    ->color('primary')
                                    ->action(function (Get $get, Set $set) {
                                        $userName = auth()->user()?->name ?? 'NOC Team';
                                        $current = (string) ($get('deskripsi_email') ?? '');
                                        $signatureHtml = "<p><br></p><p>--</p><p><strong>Salam hormat,</strong><br>{$userName}<br>Network Operation Center (NOC)<br><strong>PT Global Solusindo Network</strong></p>";
                                        $set('deskripsi_email', $current . $signatureHtml);
                                    })
                            ),
                    ])
                    ->columnSpanFull(),

                Section::make('Tanda Tangan Pengirim (Digital Signature)')
                    ->description('Opsional: Tanda tangan digital atau paraf PIC/teknisi yang dapat digambar langsung pada layar.')
                    ->icon('heroicon-o-pencil-square')
                    ->collapsible()
                    ->collapsed()
                    ->schema([
                        SignaturePad::make('signature')
                            ->label('Tanda Tangan / Paraf')
                            ->penColor('#000000')
                            ->penColorOnDark('#ffffff')
                            ->columnSpanFull(),
                    ])
                    ->columnSpanFull(),
            ]);
    }
}

