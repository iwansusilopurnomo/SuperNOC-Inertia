<?php

namespace App\Filament\Resources\EndUserLogs\Tables;

use App\Models\EndUserLog;
use Carbon\Carbon;
use Filament\Actions\Action;
use Filament\Actions\CreateAction;
use Filament\Actions\DeleteAction;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Actions\ViewAction;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Select;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\Filter;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Spatie\SimpleExcel\SimpleExcelWriter;

class EndUserLogsTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->heading('Daftar Log End User')
            ->description('Catatan gangguan end user, termasuk informasi tentang nama end user, POP, daerah, kendala, waktu mulai dan selesai, serta tindakan perbaikan yang dilakukan.')
            ->defaultSort('time_start', 'desc')
            ->paginated([10, 25, 50, 200])
            ->defaultPaginationPageOption(10)
            ->filtersTriggerAction(
                fn (Action $action) => $action->icon('heroicon-o-funnel')
            )
            ->columns([
                TextColumn::make('nama_enduser')->label('Nama End User')->searchable()->sortable(),
                TextColumn::make('nama_pop')->label('Nama POP')->searchable()->sortable(),
                TextColumn::make('nama_daerah')->label('Daerah')->searchable()->sortable()->toggleable(isToggledHiddenByDefault: true),
                TextColumn::make('kendala_enduser')->label('Kendala')->sortable(),
                TextColumn::make('media_enduser')->label('Media Lapor')->sortable()->toggleable(isToggledHiddenByDefault: true),
                TextColumn::make('detail_kendala')->label('Detail Kendala')->wrap()->toggleable(isToggledHiddenByDefault: true),
                TextColumn::make('time_start')->label('Waktu Mulai')->dateTime()->sortable(),
                TextColumn::make('time_resolved')->label('Waktu Selesai')->dateTime()->sortable()->toggleable(),
                TextColumn::make('duration')->label('Durasi (Menit)')->toggleable(),
                TextColumn::make('detail_perbaikan')->label('Detail Perbaikan')->wrap()->toggleable(isToggledHiddenByDefault: true),
                TextColumn::make('analisa_kendala')->label('Analisa Kendala')->wrap()->toggleable(isToggledHiddenByDefault: true),
                TextColumn::make('nama_router')->label('Nama Router')->wrap()->toggleable(isToggledHiddenByDefault: true),
                TextColumn::make('ip_router')->label('IP Router')->wrap()->toggleable(isToggledHiddenByDefault: true),
                TextColumn::make('detail_perubahan')->label('Detail Perubahan')->wrap()->toggleable(isToggledHiddenByDefault: true),
                TextColumn::make('nama_noc')->label('Nama NOC')->searchable()->sortable(),
                TextColumn::make('status_kendala')
                    ->label('Status')
                    ->formatStateUsing(fn ($state) => match ($state) {
                        'Closed' => 'Closed',
                        'Open' => 'Open',
                        default => ucfirst($state),
                    })
                    ->color(fn ($state) => match ($state) {
                        'Closed' => 'success',
                        'Open' => 'danger',
                        default => null,
                    })
                    ->badge()
                    ->sortable()
                    ->searchable(),
            ])
            ->filters([
                SelectFilter::make('kendala_enduser')
                    ->label('Pilih Kendala')
                    ->native(false)
                    ->options([
                        'Internet Down' => 'Internet Down',
                        'Internet Lambat' => 'Internet Lambat',
                        'Intermittent' => 'Intermittent',
                        'Request Konfigurasi' => 'Request Konfigurasi',
                        'Lainnya' => 'Lainnya',
                    ]),

                Filter::make('nama_enduser')
                    ->form([
                        Select::make('nama_enduser')
                            ->label('Nama End User')
                            ->options(fn () => EndUserLog::query()
                                ->whereNotNull('nama_enduser')
                                ->distinct()
                                ->pluck('nama_enduser', 'nama_enduser')
                            )
                            ->searchable()
                            ->native(false),
                    ])
                    ->query(fn (Builder $query, array $data) => $query
                        ->when($data['nama_enduser'], fn ($q, $value) => $q->where('nama_enduser', $value))
                    )
                    ->indicateUsing(fn (array $data): array =>
                        $data['nama_enduser'] ? ["End User: {$data['nama_enduser']}"] : []
                    ),

                Filter::make('nama_pop')
                    ->form([
                        Select::make('nama_pop')
                            ->label('Nama POP')
                            ->options(fn () => EndUserLog::query()
                                ->whereNotNull('nama_pop')
                                ->distinct()
                                ->pluck('nama_pop', 'nama_pop')
                            )
                            ->searchable()
                            ->native(false),
                    ])
                    ->query(fn (Builder $query, array $data) => $query
                        ->when($data['nama_pop'], fn ($q, $value) => $q->where('nama_pop', $value))
                    )
                    ->indicateUsing(fn (array $data): array =>
                        $data['nama_pop'] ? ["POP: {$data['nama_pop']}"] : []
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

                Filter::make('status_kendala')
                    ->form([
                        Select::make('status_kendala')
                            ->label('Pilih Status')
                            ->options(['Open' => 'Open', 'Closed' => 'Closed'])
                            ->placeholder('Semua Status')
                            ->native(false),
                    ])
                    ->query(fn (Builder $query, array $data) => $query
                        ->when($data['status_kendala'], fn ($q, $value) => $q->where('status_kendala', $value))
                    ),
            ])
            ->recordActions([
                EditAction::make(),
                ViewAction::make(),
                DeleteAction::make(),
            ])
            ->headerActions([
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
                                    $scalar = array_values(array_filter($row, fn ($v) => !is_array($v)));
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
                            'Nama End User'      => (string) ($item->nama_enduser ?? ''),
                            'Nama POP'           => (string) ($item->nama_pop ?? ''),
                            'Nama Daerah'        => (string) ($item->nama_daerah ?? ''),
                            'Kendala End User'   => (string) ($item->kendala_enduser ?? ''),
                            'Media Lapor'        => (string) ($item->media_enduser ?? ''),
                            'Detail Kendala'     => (string) ($item->detail_kendala ?? ''),
                            'Waktu Mulai'        => $item->time_start?->format('Y-m-d H:i:s') ?? '',
                            'Waktu Selesai'      => $item->time_resolved?->format('Y-m-d H:i:s') ?? '',
                            'Durasi (Menit)'     => (string) ($item->duration ?? ''),
                            'Detail Perbaikan'   => (string) ($item->detail_perbaikan ?? ''),
                            'Analisa Kendala'    => (string) ($item->analisa_kendala ?? ''),
                            'Nama Router'        => $extractRepeater($item->nama_router),
                            'IP Router'          => $extractRepeater($item->ip_router),
                            'Detail Perubahan'   => $extractRepeater($item->detail_perubahan),
                            'Nama NOC'           => $extractRepeater($item->nama_noc),
                            'Status'             => match ($item->status_kendala) {
                                'Closed' => 'Closed',
                                'Open'   => 'Open',
                                default  => ucfirst((string) ($item->status_kendala ?? '')),
                            },
                        ])->toArray();

                        $fileName = 'end-user-log-' . now()->format('Y-m-d-His') . '.xlsx';

                        return response()->streamDownload(function () use ($data) {
                            SimpleExcelWriter::streamDownload('php://output', 'xlsx')
                                ->addRows($data)
                                ->close();
                        }, $fileName);
                    }),

                CreateAction::make()
                    ->label('Tambah Log Baru')
                    ->icon('heroicon-o-plus')
                    ->color('primary')
                    ->modal(),
            ])
            ->toolbarActions([
                DeleteBulkAction::make(),
            ]);
    }
}
