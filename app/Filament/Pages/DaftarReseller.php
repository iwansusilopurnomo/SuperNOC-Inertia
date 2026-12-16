<?php

namespace App\Filament\Pages;

use BackedEnum;
use Filament\Pages\Page;
use Filament\Support\Icons\Heroicon;
use Filament\Tables;
use Filament\Tables\Contracts\HasTable;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Http;

class DaftarReseller extends Page implements HasTable
{
    use Tables\Concerns\InteractsWithTable;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedUserGroup;

    public static function getNavigationGroup(): ?string
    {
        return 'Client Management';
    }
    protected static ?string $navigationLabel = 'Data Reseller';
    protected static ?int $navigationSort = 1;
    protected static ?string $title = 'Data Master Reseller';
    protected static ?string $slug = 'data-reseller';
    protected string $view = 'filament.pages.daftar-reseller';

    public function table(Table $table): Table
    {
        return $table
            ->heading('Data Master Reseller')
            ->description('Daftar seluruh mitra reseller yang terintegrasi real-time dari sistem Invoice GMDP.')
            ->records(fn () => $this->getManualPaginator()) 
            ->columns([
                Tables\Columns\TextColumn::make('id')
                    ->label('Kode Reseller')
                    ->searchable()
                    ->sortable(),
                Tables\Columns\TextColumn::make('name')
                    ->label('Nama Reseller')
                    ->searchable()
                    ->sortable()
                    ->wrap(),
                Tables\Columns\TextColumn::make('owner_name')
                    ->label('Nama Pemilik')
                    ->searchable()
                    ->placeholder('Belum diisi')
                    ->wrap(),
                Tables\Columns\TextColumn::make('nik')
                    ->label('NIK')
                    ->placeholder('Belum diisi')
                    ->toggleable(isToggledHiddenByDefault: true),
                Tables\Columns\TextColumn::make('npwp')
                    ->label('NPWP')
                    ->placeholder('Belum diisi')
                    ->toggleable(isToggledHiddenByDefault: true),
                Tables\Columns\TextColumn::make('nib')
                    ->label('NIB')
                    ->placeholder('Belum diisi')
                    ->toggleable(isToggledHiddenByDefault: true),
                Tables\Columns\TextColumn::make('phone')
                    ->label('Telepon')
                    ->placeholder('Belum diisi'),
                Tables\Columns\TextColumn::make('address')
                    ->label('Alamat')
                    ->placeholder('Belum diisi')
                    ->wrap()
                    ->limit(60),
            ])
            ->filters([
                SelectFilter::make('category')
                    ->label('Kategori Reseller')
                    ->options([
                        'SUB' => 'Sub-Reseller (SUB)',
                        'COR' => 'Corporate (COR)',
                    ])
            ])
            ->paginated([10, 25, 50, 100]);
    }

    protected function getManualPaginator(): LengthAwarePaginator
    {
        $data = $this->getResellerData();

        $search = $this->getTableSearch();
        if ($search !== null && $search !== '') {
            $searchLower = strtolower($search);
            $data = $data->filter(fn ($item) => 
                str_contains(strtolower((string)($item['id'] ?? '')), $searchLower) || 
                str_contains(strtolower((string)($item['name'] ?? '')), $searchLower) ||
                str_contains(strtolower((string)($item['owner_name'] ?? '')), $searchLower) ||
                str_contains(strtolower((string)($item['phone'] ?? '')), $searchLower)
            );
        }

        /** @var array $filterData */
        $filterData = (array) $this->getTableFilters();

        if (isset($filterData['category']['value']) && !empty($filterData['category']['value'])) {
            $category = $filterData['category']['value'];
            $data = $data->filter(fn ($item) => str_starts_with((string)($item['id'] ?? ''), (string)$category));
        }

        $sortColumn = $this->getTableSortColumn();
        $sortDirection = $this->getTableSortDirection();
        if ($sortColumn) {
            $data = $sortDirection === 'desc' ? $data->sortByDesc($sortColumn) : $data->sortBy($sortColumn);
        }

        $perPage = (int) ($this->getTableRecordsPerPage() ?: 10);
        $page = (int) request()->input('page', 1);
        
        return new LengthAwarePaginator(
            $data->forPage($page, $perPage)->values(),
            $data->count(),
            $perPage,
            $page,
            ['path' => request()->url(), 'query' => request()->query()]
        );
    }

    public static function getResellerData(): Collection
    {
        /** @var array<int, array<string, mixed>> $dataArray */
        $dataArray = cache()->remember('reseller_api_v3_clean', 300, function (): array {
            $response = Http::withHeaders([
                'Authorization' => 'Bearer IRUVaz1x5dUNWbHO4wig0bSmbtVdnpjKWxg1W5iW2k8DbBWeyObzWxsJQtbg2UG1',
            ])->withoutVerifying()->get('https://invoice.gmdp.net.id/api/private/resellers');

            $json = $response->json() ?? [];
            $data = $json['data'] ?? [];

            $formatted = [];
            foreach ($data as $item) {
                $formatted[] = [
                    'id' => $item['id'] ?? null,
                    'name' => $item['name'] ?? null,
                    'full_name' => $item['full_name'] ?? null,
                    'owner_name' => $item['owner_name'] ?? null,
                    'nik' => $item['nik'] ?? null,
                    'npwp' => $item['npwp'] ?? null,
                    'nib' => $item['nib'] ?? null,
                    'phone' => $item['phone'] ?? null,
                    'address' => $item['address'] ?? null,
                ];
            }

            // also cache the total count if present
            if (isset($json['total'])) {
                cache()->put('reseller_api_v3_total', (int) $json['total'], 300);
            }

            return $formatted; 
        });

        return collect($dataArray);
    }
}