<?php

namespace App\Filament\Resources\ActivityLogs\Tables;

use App\Models\ActivityLogs;
// use App\Models\DaftarAktivasiClient;
use Carbon\Carbon;
use Filament\Actions\Action;
use Filament\Actions\ActionGroup;
use Filament\Actions\CreateAction;
use Filament\Actions\DeleteAction;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Actions\ViewAction;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\Select;
use Filament\Notifications\Notification;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\Filter;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Storage;
use Spatie\SimpleExcel\SimpleExcelReader;
use Spatie\SimpleExcel\SimpleExcelWriter;

class ActivityLogsTable
{
    public static function configure(Table $table): Table
    {
        return $table
        ->heading('Daftar Aktivitas Jaringan')
        ->description('Catatan aktivitas jaringan, termasuk informasi tentang pelanggan, kategori masalah, deskripsi kendala, waktu mulai dan selesai, serta tindakan perbaikan yang dilakukan.')
        ->defaultSort('time_start', 'desc')
        ->paginated([10, 25, 50, 200, 300])
        ->defaultPaginationPageOption(10)
        ->filtersTriggerAction(
                fn (Action $action) => $action
                    ->icon('heroicon-o-funnel')
            )
            ->columns([
                TextColumn::make('nama_pelanggan')->label('Nama Pelanggan')->searchable()->sortable(),
                TextColumn::make('nomor_ticket')->label('Nomor Ticket')->searchable()->sortable()->toggleable(isToggledHiddenByDefault: true),
                TextColumn::make('issue_category')->label('Kategori')->sortable(),
                TextColumn::make('issue_description')->label('Deskripsi Kendala')->wrap(),
                TextColumn::make('time_start')->label('Waktu Mulai')->dateTime()->sortable(),
                TextColumn::make('time_resolved')->label('Waktu Selesai')->dateTime()->sortable()->toggleable(),
                TextColumn::make('duration')->label('Durasi (Menit)')->toggleable(),
                TextColumn::make('rfo_sent_at')->label('RFO Vendor Dikirim')->dateTime()->sortable()->placeholder('-')->toggleable(),
                TextColumn::make('action_repair')->label('Tindakan Perbaikan')->wrap()->toggleable(isToggledHiddenByDefault: true),
                TextColumn::make('analysis')->label('Analisa Kendala')->wrap()->toggleable(isToggledHiddenByDefault: true),
                TextColumn::make('nama_router')->label('Nama Router')->wrap()->toggleable(isToggledHiddenByDefault: true),
                TextColumn::make('ip_router')->label('IP Router')->wrap()->toggleable(isToggledHiddenByDefault: true),
                TextColumn::make('detail_perubahan')->label('Detail Perubahan')->wrap()->toggleable(isToggledHiddenByDefault: true),
                TextColumn::make('nama_noc')->label('Nama NOC')->searchable()->sortable(),
                TextColumn::make('nama_metro')
                    ->label('Nama Metro')
                    ->searchable()
                    ->toggleable(isToggledHiddenByDefault: true)
                    ->sortable()
                    ->formatStateUsing(fn ($state) => ActivityLogs::normalizeNamaMetro($state)),
                TextColumn::make('site_metro')->label('Site Metro')->sortable()->toggleable(isToggledHiddenByDefault: true),
                TextColumn::make('nomor_ticket')->label('Nomor Ticket')->sortable()->toggleable(isToggledHiddenByDefault: true),

                TextColumn::make('status_report')
                    ->label('Status')
                    ->formatStateUsing(fn($state) => match ($state) {
                        'Closed' => 'Closed',
                        'Open' => 'Open',
                        default => '' . ucfirst($state),
                    })
                    ->color(function ($state) {
                    return match ($state) {
                        'Closed' => 'success',
                        'Open' => 'danger',
                        default => null,
                    };
                })
                    ->badge()
                    ->sortable()
                    ->searchable(),
            ])
            ->filters([
    SelectFilter::make('issue_category')
        ->label('Pilih Kategori')
        ->native(false)
        ->options([
            'Helpdesk' => 'Helpdesk',
            'IPLC/Upstream' => 'IPLC/Upstream',
            'Trial' => 'Trial',
            'Metro-E' => 'Metro-E',
            'Internal' => 'Internal',
        ]),

    Filter::make('nama_pelanggan')
        ->form([
            Select::make('nama_pelanggan')
                ->label('Nama Pelanggan')
                ->options(fn () => ActivityLogs::query()
                    ->whereNotNull('nama_pelanggan')
                    ->distinct()
                    ->pluck('nama_pelanggan', 'nama_pelanggan')
                )
                ->searchable()
                ->native(false),
        ])
        ->query(fn (Builder $query, array $data) => $query
            ->when($data['nama_pelanggan'], fn ($q, $value) => $q->where('nama_pelanggan', $value))
        )
        ->indicateUsing(fn (array $data): array => 
            $data['nama_pelanggan'] ? ["Pelanggan: {$data['nama_pelanggan']}"] : []
        ),

    Filter::make('month_year')
        ->form([
            Select::make('year')
                ->label('Tahun')
                ->placeholder('Tahun')
                ->options(fn () => collect(range(now()->year, now()->year - 3))
                    ->mapWithKeys(fn ($y) => [$y => $y])
                    ->toArray()
                )
                ->columnSpanFull()
                ->native(false),
        ])
        ->query(fn (Builder $query, array $data) => $query
            ->when($data['year'], fn ($q, $year) => $q->whereYear('time_start', $year))
        )
        ->columns(2),

    Filter::make('time_start_range')
        ->label('Rentang Waktu Mulai')
        ->form([
            DatePicker::make('from')
                ->placeholder('Tanggal Mulai')
                ->label('Dari Tanggal')
                ->native(false),
            DatePicker::make('until')
                ->placeholder('Tanggal Akhir')
                ->label('Sampai Tanggal')
                ->native(false),
        ])
        ->query(fn (Builder $query, array $data): Builder => $query
            ->when($data['from'], fn ($q, $date) => $q->whereDate('time_start', '>=', $date))
            ->when($data['until'], fn ($q, $date) => $q->whereDate('time_start', '<=', $date))
        )
        ->indicateUsing(function (array $data): array {
            $indicators = [];
            if ($data['from'] ?? null) {
                $indicators[] = 'Dari: ' . Carbon::parse($data['from'])->toFormattedDateString();
            }
            if ($data['until'] ?? null) {
                $indicators[] = 'Sampai: ' . Carbon::parse($data['until'])->toFormattedDateString();
            }
            return $indicators;
        })->columns(2),

        Filter::make('nama_metro')
        ->label('Pilih Nama Metro')
        ->form([
            Select::make('nama_metro')
                ->label('Nama Metro')
                ->options(function () {
                    $standard = [
                        'iForte'     => 'iForte',
                        'FiberStar'  => 'FiberStar',
                        'ICON+'      => 'ICON+',
                        'TIS'        => 'TIS',
                        'Telkom'     => 'Telkom',
                        'LintasArta' => 'LintasArta',
                        'FMI'        => 'FMI',
                        'Indosat'    => 'Indosat',
                        'HSP'        => 'HSP',
                        'XL'         => 'XL',
                        'Rising8'    => 'Rising8',
                        'Moratel'    => 'Moratel',
                        'Matrix'     => 'Matrix',
                        'SEAX'       => 'SEAX',
                    ];

                    $raw = ActivityLogs::query()
                        ->whereNotNull('nama_metro')
                        ->where('nama_metro', '!=', '')
                        ->distinct()
                        ->pluck('nama_metro')
                        ->map(fn ($item) => ActivityLogs::normalizeNamaMetro((string) $item))
                        ->filter()
                        ->unique();

                    $result = $standard;
                    foreach ($raw as $val) {
                        if (! isset($result[$val])) {
                            $result[$val] = $val;
                        }
                    }

                    return $result;
                })
                ->placeholder('Semua Metro')
                ->searchable()
                ->native(false),
        ])
        ->query(function (Builder $query, array $data) {
            $value = $data['nama_metro'] ?? null;
            if (! $value) {
                return $query;
            }

            $known = ActivityLogs::getKnownMetros();

            if (isset($known[$value])) {
                $searchPatterns = $known[$value]['search'];
                return $query->where(function (Builder $q) use ($searchPatterns, $value) {
                    $q->where('nama_metro', $value);
                    foreach ($searchPatterns as $pattern) {
                        $q->orWhere('nama_metro', 'like', $pattern);
                    }
                });
            }

            return $query->where('nama_metro', 'like', "%{$value}%");
        })
        ->indicateUsing(fn (array $data): array => 
            filled($data['nama_metro'] ?? null) ? ["Metro: {$data['nama_metro']}"] : []
        ),

        Filter::make('site_metro')
        ->label('Pilih Site Metro')
        ->form([
            Select::make('site_metro')
                ->label('Site Metro')
                ->options(fn () => ActivityLogs::query()
                    ->whereNotNull('site_metro')
                    ->distinct()
                    ->pluck('site_metro', 'site_metro')
                )
                ->placeholder('Semua Site Metro')
                ->native(false),
        ])
        ->query(fn (Builder $query, array $data) => $query
            ->when($data['site_metro'], fn ($q, $value) => $q->where('site_metro', $value))
        ),

    Filter::make('status_report')
        ->form([
            Select::make('status_report')
                ->label('Pilih Status')
                ->options(fn () => ActivityLogs::query()
                    ->whereNotNull('status_report')
                    ->distinct()
                    ->pluck('status_report', 'status_report')
                )
                ->placeholder('Semua Status')
                ->native(false),
        ])
        ->query(fn (Builder $query, array $data) => $query
            ->when($data['status_report'], fn ($q, $value) => $q->where('status_report', $value))
        ),
])
            ->recordActions([
                EditAction::make(),
                ViewAction::make(),
                DeleteAction::make(),
                ActionGroup::make([
                    Action::make('pdf_gmdp')
                        ->label('Preview RFO GMDP')
                        ->icon('heroicon-o-document-text')
                        ->url(fn ($record) => route('print.gmdp', $record))
                        ->openUrlInNewTab(),

                    Action::make('pdf_datakom')
                        ->label('Preview RFO Datakom')
                        ->icon('heroicon-o-document-text')
                        ->url(fn ($record) => route('print.datakom', $record))
                        ->openUrlInNewTab(),
                ])->label('Cetak PDF')->icon('heroicon-m-printer')->color('info')
            ])
            ->headerActions([
                Action::make('import_excel')
                    ->label('Import Excel')
                    ->icon('heroicon-o-arrow-down-tray')
                    ->color('success')
                    ->form([
                        FileUpload::make('file')
                            ->label('File Excel')
                            ->disk('local')
                            ->directory('imports')
                            ->visibility('private')
                            ->acceptedFileTypes([
                                'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
                                'application/vnd.ms-excel',
                                'text/csv',
                            ])
                            ->required(),
                    ])
                    ->action(function (array $data) {
                        $path = Storage::disk('local')->path($data['file']);

                        $toRepeaterArray = function ($value, string $fieldKey) {
                            if ($value === null || $value === '') {
                                return null;
                            }
                            return collect(explode(',', (string) $value))
                                ->map(fn ($v) => trim($v))
                                ->filter()
                                ->map(fn ($v) => [$fieldKey => $v])
                                ->values()
                                ->toArray();
                        };

                        $toNullableString = function ($value) {
                            if ($value === null || $value === '') {
                                return null;
                            }
                            if ($value instanceof \DateTimeInterface) {
                                return $value->format('Y-m-d H:i:s');
                            }
                            return trim((string) $value);
                        };

                        $toTicketString = function ($value) {
                            if ($value === null || $value === '') {
                                return null;
                            }
                            if ($value instanceof \DateTimeInterface) {
                                return $value->format('Y-m-d H:i:s');
                            }
                            if (is_numeric($value)) {
                                return number_format((float) $value, 0, '', '');
                            }
                            return trim((string) $value);
                        };

                        $toDateTime = function ($value) {
                            if ($value === null || $value === '') {
                                return null;
                            }
                            if ($value instanceof \DateTimeInterface) {
                                return Carbon::instance($value);
                            }
                            $value = trim(preg_replace('/\s+/', ' ', (string) $value));
                            try {
                                return Carbon::parse($value);
                            } catch (\Throwable $e) {
                                $stripped = trim(preg_replace('/\s*(AM|PM)\s*$/i', '', $value));
                                try {
                                    return Carbon::parse($stripped);
                                } catch (\Throwable $e2) {
                                    return null;
                                }
                            }
                        };

                        $imported = 0;
                        $failed = 0;
                        $errorMessages = [];
                        $rowNumber = 1;

                        try {
                            if (!file_exists($path)) {
                                throw new \RuntimeException("File tidak ditemukan di path: {$path}");
                            }

                            $rows = SimpleExcelReader::create($path)->getRows();

                            foreach ($rows as $row) {
                                $rowNumber++;

                                try {
                                    $namaRouter      = $toRepeaterArray($row['Nama Router'] ?? null, 'nama_router');
                                    $ipRouter        = $toRepeaterArray($row['IP Router'] ?? null, 'ip_router');
                                    $detailPerubahan = $toRepeaterArray($row['Detail Perubahan'] ?? null, 'detail_perubahan');
                                    $nomorTicket     = $toTicketString($row['Nomor Ticket'] ?? ($row['Nomor Ticker'] ?? null));
                                    $timeStart       = $toDateTime($row['Waktu Mulai'] ?? null);
                                    $timeResolved    = $toDateTime($row['Waktu Selesai'] ?? null);
                                    $rfoSentAt       = $toDateTime($row['Waktu RFO Vendor Dikirim'] ?? ($row['RFO Vendor Dikirim'] ?? null));

                                    $duration = null;
                                    if ($timeStart && $timeResolved) {
                                        $duration = (int) floor($timeStart->diffInSeconds($timeResolved) / 60);
                                    }

                                    $payload = [
                                        'nama_pelanggan'    => $toNullableString($row['Nama Pelanggan'] ?? null),
                                        'nomor_ticket'      => $nomorTicket,
                                        'issue_category'    => $toNullableString($row['Kategori'] ?? null),
                                        'issue_description' => $toNullableString($row['Deskripsi Kendala'] ?? null),
                                        'time_start'        => $timeStart,
                                        'time_resolved'     => $timeResolved,
                                        'rfo_sent_at'       => $rfoSentAt,
                                        'duration'          => $duration,
                                        'action_repair'     => $toNullableString($row['Tindakan Perbaikan'] ?? null),
                                        'analysis'          => $toNullableString($row['Analisa Kendala'] ?? null),
                                        'nama_noc'          => $toNullableString($row['Nama NOC'] ?? null),
                                        'nama_router'       => $namaRouter,
                                        'ip_router'         => $ipRouter,
                                        'detail_perubahan'  => $detailPerubahan,
                                        'has_change'        => !empty($namaRouter) || !empty($ipRouter) || !empty($detailPerubahan),
                                        'nama_metro'        => ActivityLogs::normalizeNamaMetro($toNullableString($row['Nama Metro'] ?? null)),
                                        'site_metro'        => $toNullableString($row['Site Metro'] ?? null),
                                        'status_report'     => $toNullableString($row['Status'] ?? null),
                                    ];

                                    if ($nomorTicket !== null) {
                                        ActivityLogs::updateOrCreate(
                                            ['nomor_ticket' => $nomorTicket],
                                            $payload
                                        );
                                    } else {
                                        ActivityLogs::create($payload);
                                    }

                                    $imported++;
                                } catch (\Throwable $e) {
                                    $failed++;
                                    if (count($errorMessages) < 5) {
                                        $errorMessages[] = "Baris {$rowNumber}: " . $e->getMessage();
                                    }
                                }
                            }
                        } catch (\Throwable $e) {
                            $errorMessages[] = 'Error umum: ' . $e->getMessage();
                        } finally {
                            if (file_exists($path)) {
                                Storage::disk('local')->delete($data['file']);
                            }
                        }

                        $body = "{$imported} data berhasil diimport" . ($failed > 0 ? ", {$failed} baris gagal." : '.');
                        if (!empty($errorMessages)) {
                            $body .= "\n" . implode("\n", $errorMessages);
                        }

                        Notification::make()
                            ->title($failed > 0 && $imported === 0 ? 'Import gagal' : 'Import selesai')
                            ->body($body)
                            ->color($failed > 0 && $imported === 0 ? 'danger' : 'success')
                            ->send();
                    })
                    ->modalHeading('Import Data dari Excel')
                    ->modalSubmitActionLabel('Import')
                    ->modalDescription('Unggah file Excel (.xlsx/.csv) sesuai format template untuk mengimpor data aktivitas jaringan.'),

                Action::make('export_excel')
                    ->label('Export to Excel')
                    ->icon('heroicon-o-arrow-up-tray')
                    ->color('warning')
                    ->action(function ($livewire) {
                $records = $livewire->getTableRecords();

                $extractRepeater = function ($value) {
                    if (!is_array($value)) {
                        return (string) ($value ?? '');
                    }

                    $parts = [];
                    foreach ($value as $row) {
                        if (is_array($row)) {
                            $scalar = array_values(array_filter($row, fn($v) => !is_array($v)));
                            if (!empty($scalar)) {
                                $parts[] = (string) $scalar[0];
                            }
                        } else {
                            $parts[] = (string) $row;
                        }
                    }

                    return implode(', ', $parts);
                };

                $data = $records->map(fn ($item) => [
    'Nama Pelanggan'    => (string) ($item->nama_pelanggan ?? ''),
    'Nomor Ticket'      => (string) ($item->nomor_ticket ?? ''),
    'Kategori'          => (string) ($item->issue_category ?? ''),
    'Deskripsi Kendala' => (string) ($item->issue_description ?? ''),
    'Waktu Mulai'             => $item->time_start?->format('Y-m-d H:i:s') ?? '',
    'Waktu Selesai'           => $item->time_resolved?->format('Y-m-d H:i:s') ?? '',
    'Durasi (Menit)'          => (string) ($item->duration ?? ''),
    'Waktu RFO Vendor Dikirim'=> $item->rfo_sent_at?->format('Y-m-d H:i:s') ?? '',
    'Tindakan Perbaikan'=> (string) ($item->action_repair ?? ''),

    'Analisa Kendala'   => $extractRepeater($item->analysis),
    'Nama Router'       => $extractRepeater($item->nama_router),
    'IP Router'         => $extractRepeater($item->ip_router),
    'Detail Perubahan'  => $extractRepeater($item->detail_perubahan),
    'Nama NOC'          => $extractRepeater($item->nama_noc),

    'Nama Metro'        => preg_replace('/iforte/i', 'iForte', $extractRepeater($item->nama_metro)),
    'Site Metro'        => $extractRepeater($item->site_metro),
    'Nomor Ticker'        => $extractRepeater($item->nomor_ticket   ),
    'Status'            => match ($item->status_report) {
                            'Closed' => 'Closed',
                            'Open'   => 'Open',
                            default  => ucfirst($extractRepeater($item->status_report)),
                        },
])->toArray();

        $fileName = 'daily-report-' . now()->format('Y-m-d-His') . '.xlsx';

        return response()->streamDownload(function () use ($data) {
            SimpleExcelWriter::streamDownload('php://output', 'xlsx')
                ->addRows($data)
                ->close();
        }, $fileName);
    }),

                Action::make('export_metro_kendala')
                    ->label('Export Kendala Metro')
                    ->icon('heroicon-o-arrow-down-tray')
                    ->color('info')
                    ->modalHeading('Export Kendala Metro (Metro-E)')
                    ->modalDescription('Pilih nama metro, bulan, dan tahun untuk mengekspor data kendala Metro-E ke Excel.')
                    ->modalSubmitActionLabel('Download Excel')
                    ->form([
                        Select::make('nama_metro')
                            ->label('Nama Vendor Metro')
                            ->options(function () {
                                $standard = [
                                    'all'        => 'Semua Vendor Metro',
                                    'iForte'     => 'iForte',
                                    'FiberStar'  => 'FiberStar',
                                    'ICON+'      => 'ICON+',
                                    'TIS'        => 'TIS',
                                    'Telkom'     => 'Telkom',
                                    'LintasArta' => 'LintasArta',
                                    'FMI'        => 'FMI',
                                    'Indosat'    => 'Indosat',
                                    'HSP'        => 'HSP',
                                    'XL'         => 'XL',
                                    'Rising8'    => 'Rising8',
                                    'Moratel'    => 'Moratel',
                                    'Matrix'     => 'Matrix',
                                    'SEAX'       => 'SEAX',
                                ];

                                $raw = ActivityLogs::query()
                                    ->whereNotNull('nama_metro')
                                    ->where('nama_metro', '!=', '')
                                    ->distinct()
                                    ->pluck('nama_metro')
                                    ->map(fn ($item) => ActivityLogs::normalizeNamaMetro((string) $item))
                                    ->filter()
                                    ->unique();

                                $result = $standard;
                                foreach ($raw as $val) {
                                    if (! isset($result[$val])) {
                                        $result[$val] = $val;
                                    }
                                }

                                return $result;
                            })
                            ->default(function ($livewire) {
                                $filterState = $livewire->getTableFilterState('nama_metro') ?? [];
                                return $filterState['nama_metro'] ?? 'all';
                            })
                            ->searchable()
                            ->required()
                            ->native(false),

                        Select::make('bulan')
                            ->label('Bulan')
                            ->options([
                                1  => 'Januari',
                                2  => 'Februari',
                                3  => 'Maret',
                                4  => 'April',
                                5  => 'Mei',
                                6  => 'Juni',
                                7  => 'Juli',
                                8  => 'Agustus',
                                9  => 'September',
                                10 => 'Oktober',
                                11 => 'November',
                                12 => 'Desember',
                            ])
                            ->default(function ($livewire) {
                                $monthMap = [
                                    'januari'   => 1,
                                    'februari'  => 2,
                                    'maret'     => 3,
                                    'april'     => 4,
                                    'mei'       => 5,
                                    'juni'      => 6,
                                    'juli'      => 7,
                                    'agustus'   => 8,
                                    'september' => 9,
                                    'oktober'   => 10,
                                    'november'  => 11,
                                    'desember'  => 12,
                                ];
                                $tab = $livewire->activeTab ?? null;
                                if ($tab && isset($monthMap[strtolower($tab)])) {
                                    return $monthMap[strtolower($tab)];
                                }
                                return now()->month;
                            })
                            ->required()
                            ->native(false),

                        Select::make('tahun')
                            ->label('Tahun')
                            ->options(function () {
                                $currentYear = now()->year;
                                $years = range($currentYear - 3, $currentYear + 1);
                                return array_combine($years, $years);
                            })
                            ->default(function ($livewire) {
                                $filterState = $livewire->getTableFilterState('month_year') ?? [];
                                return $filterState['year'] ?? now()->year;
                            })
                            ->required()
                            ->native(false),
                    ])
                    ->action(function (array $data) {
                        $query = ActivityLogs::query()
                            ->where(function (Builder $q) {
                                $q->where('issue_category', 'Metro-E')
                                  ->orWhere('issue_category', 'like', '%metro%');
                            });

                        $metro = $data['nama_metro'] ?? 'all';
                        $metroLabel = ($metro === 'all' || empty($metro)) ? 'Semua-Metro' : $metro;

                        if (filled($metro) && $metro !== 'all') {
                            $known = ActivityLogs::getKnownMetros();
                            if (isset($known[$metro])) {
                                $searchPatterns = $known[$metro]['search'];
                                $query->where(function (Builder $q) use ($searchPatterns, $metro) {
                                    $q->where('nama_metro', $metro);
                                    foreach ($searchPatterns as $pattern) {
                                        $q->orWhere('nama_metro', 'like', $pattern);
                                    }
                                });
                            } else {
                                $query->where('nama_metro', 'like', "%{$metro}%");
                            }
                        }

                        $bulan = (int) ($data['bulan'] ?? now()->month);
                        $tahun = (int) ($data['tahun'] ?? now()->year);

                        $query->whereMonth('time_start', $bulan)
                              ->whereYear('time_start', $tahun)
                              ->orderBy('time_start', 'asc');

                        $records = $query->get();

                        $monthNames = [
                            1  => 'Januari', 2  => 'Februari', 3  => 'Maret',
                            4  => 'April',   5  => 'Mei',      6  => 'Juni',
                            7  => 'Juli',    8  => 'Agustus',  9  => 'September',
                            10 => 'Oktober', 11 => 'November', 12 => 'Desember',
                        ];
                        $monthName = $monthNames[$bulan] ?? "Bulan-{$bulan}";

                        if ($records->isEmpty()) {
                            Notification::make()
                                ->title('Data Tidak Ditemukan')
                                ->body("Tidak ada data kendala Metro-E untuk {$metroLabel} pada bulan {$monthName} {$tahun}.")
                                ->warning()
                                ->send();

                            return null;
                        }

                        $extractRepeater = function ($value) {
                            if (! is_array($value)) {
                                return (string) ($value ?? '');
                            }

                            $parts = [];
                            foreach ($value as $row) {
                                if (is_array($row)) {
                                    $scalar = array_values(array_filter($row, fn ($v) => ! is_array($v)));
                                    if (! empty($scalar)) {
                                        $parts[] = (string) $scalar[0];
                                    }
                                } else {
                                    $parts[] = (string) $row;
                                }
                            }

                            return implode(', ', $parts);
                        };

                        $rows = $records->values()->map(function ($item, $index) use ($extractRepeater) {
                            return [
                                'No'                 => $index + 1,
                                'Nama Pelanggan'     => (string) ($item->nama_pelanggan ?? ''),
                                'Nomor Ticket'       => (string) ($item->nomor_ticket ?? ''),
                                'Kategori'           => (string) ($item->issue_category ?? ''),
                                'Nama Metro'         => ActivityLogs::normalizeNamaMetro($item->nama_metro) ?: (string) ($item->nama_metro ?? ''),
                                'Site Metro'         => $extractRepeater($item->site_metro),
                                'Deskripsi Kendala'  => (string) ($item->issue_description ?? ''),
                                'Waktu Mulai'               => $item->time_start?->format('Y-m-d H:i:s') ?? '',
                                'Waktu Selesai'             => $item->time_resolved?->format('Y-m-d H:i:s') ?? '',
                                'Durasi (Menit)'            => (string) ($item->duration ?? ''),
                                'Waktu RFO Vendor Dikirim'  => $item->rfo_sent_at?->format('Y-m-d H:i:s') ?? '',
                                'Tindakan Perbaikan' => (string) ($item->action_repair ?? ''),
                                'Analisa Kendala'    => $extractRepeater($item->analysis),
                                'Nama Router'        => $extractRepeater($item->nama_router),
                                'IP Router'          => $extractRepeater($item->ip_router),
                                'Detail Perubahan'   => $extractRepeater($item->detail_perubahan),
                                'Nama NOC'           => $extractRepeater($item->nama_noc),
                                'Status'             => match ($item->status_report) {
                                    'Closed' => 'Closed',
                                    'Open'   => 'Open',
                                    default  => ucfirst($extractRepeater($item->status_report)),
                                },
                            ];
                        })->toArray();

                        $slugMetro = \Illuminate\Support\Str::slug($metroLabel);
                        $fileName = "kendala-metro-{$slugMetro}-" . strtolower($monthName) . "-{$tahun}.xlsx";

                        return response()->streamDownload(function () use ($rows) {
                            SimpleExcelWriter::streamDownload('php://output', 'xlsx')
                                ->addRows($rows)
                                ->close();
                        }, $fileName);
                    }),

    CreateAction::make()
                    ->label('Tambah Reports Baru')
                    ->icon('heroicon-o-plus')
                    ->color('primary')
                    ->modal(),
            ])
            ->toolbarActions([
                    DeleteBulkAction::make(),
            ]);
            
    }
}