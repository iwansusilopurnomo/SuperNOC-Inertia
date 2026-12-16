<?php

namespace App\Filament\Resources\DaftarMetros\Tables;

use App\Models\DaftarMetro;
use Filament\Actions\Action;
use Filament\Actions\CreateAction;
use Filament\Actions\DeleteAction;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Actions\ViewAction;
use Filament\Forms\Components\Select;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\Filter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;

class DaftarMetrosTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->heading('Daftar Metro')
            ->description('Data jaringan metro per pelanggan, mencakup informasi vendor metro, site, kapasitas, ID metro, nama sales, dan tanggal aktivasi.')
            ->defaultSort('time_start', 'desc')
            ->paginated([10, 25, 50, 200])
            ->defaultPaginationPageOption(10)
            ->filtersTriggerAction(
                    fn (Action $action) => $action
                        ->icon('heroicon-o-funnel')
                )
            ->columns([
                TextColumn::make('nama_pelanggan')->label('Nama Pelanggan')->searchable(),
                TextColumn::make('nama_metro')
                    ->label('Nama Vendor Metro')
                    ->searchable()
                    ->sortable()
                    ->formatStateUsing(fn ($state) => DaftarMetro::normalizeNamaMetro($state)),
                TextColumn::make('site_metro')->label('Site Metro')->copyable()->searchable(),
                TextColumn::make('kapasitas_metro')->label('Kapasitas Metro')->searchable(),
                TextColumn::make('id_metro')->label('ID Metro')->wrap()->copyable()->searchable(),
                TextColumn::make('nama_sales')->label('Nama Sales')->searchable(),
                TextColumn::make('aktivasi_metro')->label('Tanggal Aktivasi Metro')->searchable()->date('d M Y'),
                TextColumn::make('status_metro')
                ->label('Status Layanan')
                ->label('Status')
                ->icon(fn (string $state): string => match ($state) {
                    'progress' => 'heroicon-m-clock',
                    'aktif' => 'heroicon-m-document-check',
                    'nonaktif' => 'heroicon-m-wrench-screwdriver',
                    'pending' => 'heroicon-m-wrench-screwdriver',
                    default => 'heroicon-m-question-mark-circle',
                })
                    ->formatStateUsing(fn($state) => match ($state) {
                        'aktif' => 'Aktif',
                        'nonaktif' => 'Nonaktif',
                        'progress' => 'Progress',
                        'pending' => 'Pending',
                        default => '' . ucfirst($state),
                    })
                    ->color(function ($state) {
                    return match ($state) {
                        'aktif' => 'success',
                        'nonaktif' => 'danger',
                        'progress' => 'warning',
                        'pending' => 'warning',
                        default => null,
                    };
                })
                    ->badge()
                    ->sortable()
                    ->searchable(),
            ])
            ->filters([
                Filter::make('nama_pelanggan')
                ->form([
                    Select::make('nama_pelanggan')
                        ->label('Nama Pelanggan')
                        ->options(fn () => DaftarMetro::query()
                            ->whereNotNull('nama_pelanggan')
                            ->distinct()
                            ->pluck('nama_pelanggan', 'nama_pelanggan')
                        )
                        ->searchable()
                        ->native(false),
                ])
                ->query(fn (Builder $query, array $data) => $query
                    ->when($data['nama_pelanggan'], fn ($q, $value) => $q->where        ('nama_pelanggan', $value))
                )
                ->indicateUsing(fn (array $data): array => 
                    $data['nama_pelanggan'] ? ["Pelanggan: {$data['nama_pelanggan']}"]      : []
                ),
                Filter::make('nama_metro')
                ->label('Pilih Nama Metro')
                ->form([
                    Select::make('nama_metro')
                        ->label('Nama Metro')
                        ->options(function () {
                            $standard = [
                                'PT Aplikanusa Lintasarta'         => 'PT Aplikanusa Lintasarta (LintasArta)',
                                'PT iForte Solusi Infotek'          => 'PT iForte Solusi Infotek (iForte)',
                                'PT Mega Akses Persada'             => 'PT Mega Akses Persada (FiberStar / Rising8)',
                                'PT Indonesia Comnets Plus'         => 'PT Indonesia Comnets Plus (ICON+)',
                                'PT Trans Indonesia Superkoridor'   => 'PT Trans Indonesia Superkoridor (TIS)',
                                'PT Telekomunikasi Indonesia'       => 'PT Telekomunikasi Indonesia (Telkom)',
                                'PT Fiber Media Indonesia'          => 'PT Fiber Media Indonesia (FMI)',
                                'PT Indosat Tbk'                    => 'PT Indosat Tbk (Indosat)',
                                'PT Parsaoran Global Datatrans'     => 'PT Parsaoran Global Datatrans (HSP)',
                                'PT XLSMART Telecom Sejahtera Tbk'  => 'PT XLSMART Telecom Sejahtera Tbk (XL)',
                                'PT Ekamas Mora Republik Tbk'       => 'PT Ekamas Mora Republik Tbk (Moratel)',
                                'PT NAP Info Lintas Nusa'           => 'PT NAP Info Lintas Nusa (Matrix)',
                                'SEAX Global'                       => 'SEAX Global',
                            ];

                            $raw = DaftarMetro::query()
                                ->whereNotNull('nama_metro')
                                ->where('nama_metro', '!=', '')
                                ->distinct()
                                ->pluck('nama_metro')
                                ->map(fn ($item) => DaftarMetro::normalizeNamaMetro((string) $item))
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

                    $known = DaftarMetro::getKnownMetros();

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
                Filter::make('status_metro')
                ->form([
                    Select::make('status_metro')
                        ->label('Pilih Status')
                        ->options(fn () => DaftarMetro::query()
                            ->whereNotNull('status_metro')
                            ->distinct()
                            ->pluck('status_metro', 'status_metro')
                        )
                        ->placeholder('Semua Status')
                        ->native(false),
                ])
                ->query(fn (Builder $query, array $data) => $query
                    ->when($data['status_metro'], fn ($q, $value) => $q->where     ('status_metro', $value))
                ),
            ])
            ->recordActions([
                ViewAction::make(),
                EditAction::make(),
                DeleteAction::make(),
            ])
            ->headerActions([
                CreateAction::make()
                    ->label('Tambah Daftar Metro Baru')
                    ->icon('heroicon-o-plus')
                    ->color('primary'),
            ])
            ->toolbarActions([
                    DeleteBulkAction::make(),
            ]);
    }
}
