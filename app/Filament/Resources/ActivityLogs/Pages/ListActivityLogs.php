<?php

namespace App\Filament\Resources\ActivityLogs\Pages;

use App\Filament\Resources\ActivityLogs\ActivityLogsResource;
use Filament\Resources\Pages\ListRecords;
use Filament\Schemas\Components\Tabs\Tab;
use Illuminate\Database\Eloquent\Builder;

class ListActivityLogs extends ListRecords
{
    protected static string $resource = ActivityLogsResource::class;
    
    /**
     * Ambil Tahun dari filter "month_filter" yang ada di Resource
     */
    protected function getFilteredYear(): ?int
    {
        $state = $this->getTableFilterState('month_filter');
        return $state['year'] ?? null;
    }

    /**
     * Ambil Bulan dari filter "month_filter" (jika diperlukan untuk logika tambahan)
     */
    protected function getFilteredMonth(): ?string
    {
        $state = $this->getTableFilterState('month_filter');
        return $state['month'] ?? null;
    }

    /**
     * Define TAB yang tampil di atas tabel
     */
    public function getTabs(): array
    {
        $currentMonth = now()->month;
        $year = $this->getFilteredYear();

        return [
            'all' => Tab::make('Semua')
                ->badge(
                    ActivityLogsResource::getModel()
                        ::when($year, fn ($q) => $q->whereYear('time_start', $year))
                        ->count()
                ),

            'januari'   => $this->monthTab('Januari', 1,  $currentMonth, $year),
            'februari'  => $this->monthTab('Februari', 2, $currentMonth, $year),
            'maret'     => $this->monthTab('Maret', 3,  $currentMonth, $year),
            'april'     => $this->monthTab('April', 4,  $currentMonth, $year),
            'mei'       => $this->monthTab('Mei', 5,    $currentMonth, $year),
            'juni'      => $this->monthTab('Juni', 6,   $currentMonth, $year),
            'juli'      => $this->monthTab('Juli', 7,   $currentMonth, $year),
            'agustus'   => $this->monthTab('Agustus', 8, $currentMonth, $year),
            'september' => $this->monthTab('September', 9, $currentMonth, $year),
            'oktober'   => $this->monthTab('Oktober', 10, $currentMonth, $year),
            'november'  => $this->monthTab('November', 11, $currentMonth, $year),
            'desember'  => $this->monthTab('Desember', 12, $currentMonth, $year),
        ];
    }

    /**
     * Template Tab Per Bulan
     */
    protected function monthTab(string $label, int $month, int $currentMonth, ?int $year): Tab
    {
        return Tab::make($label)
            ->badge($this->countMonth($month, $year))
            ->modifyQueryUsing(function (Builder $query) use ($month, $year) {
                $query->whereMonth('time_start', $month);

                if ($year) {
                    $query->whereYear('time_start', $year);
                }
            })
            ->icon(null);
    }

    /**
     * Hitung jumlah record per bulan (termasuk filter tahun dari dropdown)
     */
    protected function countMonth(int $month, ?int $year = null): int
    {
        return ActivityLogsResource::getModel()
            ::whereMonth('time_start', $month)
            ->when($year, fn ($q) => $q->whereYear('time_start', $year))
            ->count();
    }

    protected function getHeaderActions(): array
    {
        return [
            // CreateAction::make(),
        ];
    }
}
