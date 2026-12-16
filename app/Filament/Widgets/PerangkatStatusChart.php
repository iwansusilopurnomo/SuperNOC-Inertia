<?php

namespace App\Filament\Widgets;

use App\Models\ActivityLogs;
use Filament\Widgets\ChartWidget;
use Illuminate\Support\Carbon;

class PerangkatStatusChart extends ChartWidget
{
    protected static ?int $sort = -1;

    /**
     * Spans 2 out of 3 columns on desktop for wide analytical view.
     */
    protected int | string | array $columnSpan = [
        'default' => 'full',
        'md' => 1,
        'lg' => 2,
    ];

    protected ?string $maxHeight = '290px';

    protected ?string $heading = 'Grafik Gangguan Metro-E';

    protected string $view = 'filament.widgets.perangkat-status-chart';

    public ?string $filter = 'this_month';

    public function updatedFilter(): void
    {
        $this->cachedData = null;
        $this->updateChartData();
    }

    protected function getFilters(): ?array
    {
        $now = Carbon::now('Asia/Jakarta');

        $options = [
            'this_month' => 'Bulan Ini (' . $now->translatedFormat('M Y') . ')',
            'this_year' => 'Sepanjang Tahun ' . $now->format('Y'),
        ];

        for ($i = 1; $i <= 6; $i++) {
            $date = $now->copy()->subMonths($i);
            $key = $date->format('Y-m');
            $options[$key] = $date->translatedFormat('F Y');
        }

        return $options;
    }

    public function getDescription(): ?string
    {
        $now = Carbon::now('Asia/Jakarta');

        if ($this->filter === 'this_month' || ! $this->filter) {
            $periode = 'bulan ini (' . $now->translatedFormat('F Y') . ')';
        } elseif ($this->filter === 'this_year') {
            $periode = 'sepanjang tahun ' . $now->format('Y');
        } else {
            $date = Carbon::createFromFormat('Y-m', $this->filter, 'Asia/Jakarta');
            $periode = $date->translatedFormat('F Y');
        }

        return "Ranking gangguan Metro-E berdasarkan nama metro terbanyak pada {$periode}.";
    }

    protected function getData(): array
    {
        $now = Carbon::now('Asia/Jakarta');

        $query = ActivityLogs::query()
            ->where('issue_category', 'Metro-E')
            ->whereNotNull('nama_metro')
            ->where('nama_metro', '!=', '');

        if ($this->filter === 'this_year') {
            $tahunSekarang = $now->format('Y');
            $query->whereRaw("strftime('%Y', time_start) = ?", [$tahunSekarang]);
        } elseif ($this->filter === 'this_month' || ! $this->filter) {
            $bulanSekarang = $now->format('m');
            $tahunSekarang = $now->format('Y');
            $query->whereRaw("strftime('%m', time_start) = ?", [$bulanSekarang])
                  ->whereRaw("strftime('%Y', time_start) = ?", [$tahunSekarang]);
        } else {
            $date = Carbon::createFromFormat('Y-m', $this->filter, 'Asia/Jakarta');
            $bulanSekarang = $date->format('m');
            $tahunSekarang = $date->format('Y');
            $query->whereRaw("strftime('%m', time_start) = ?", [$bulanSekarang])
                  ->whereRaw("strftime('%Y', time_start) = ?", [$tahunSekarang]);
        }

        $records = $query
            ->selectRaw('TRIM(nama_metro) as metro, count(*) as total')
            ->groupBy('metro')
            ->orderByDesc('total')
            ->get();

        $labels = [];
        $data = [];
        $palette = [
            '#3b82f6', // Royal Blue
            '#10b981', // Emerald
            '#f59e0b', // Amber
            '#f43f5e', // Rose
            '#8b5cf6', // Violet
            '#06b6d4', // Cyan
            '#ec4899', // Pink
            '#f97316', // Orange
            '#64748b', // Slate
        ];

        foreach ($records as $row) {
            $labels[] = $row->metro;
            $data[] = (int) $row->total;
        }

        if (empty($labels)) {
            $labels = ['Belum Ada Gangguan Metro-E'];
            $data = [0];
            $backgroundColors = ['rgba(148, 163, 184, 0.35)'];
        } else {
            $backgroundColors = [];
            foreach ($data as $index => $val) {
                $backgroundColors[] = $palette[$index % count($palette)];
            }
        }

        return [
            'datasets' => [
                [
                    'label' => 'Total Gangguan',
                    'data' => $data,
                    'backgroundColor' => $backgroundColors,
                    'borderColor' => $backgroundColors,
                    'borderWidth' => 0,
                    'borderRadius' => 6,
                    'borderSkipped' => false,
                    'maxBarThickness' => 48,
                ],
            ],
            'labels' => $labels,
        ];
    }

    protected function getType(): string
    {
        return 'bar';
    }

    protected function getOptions(): array
    {
        return [
            'responsive' => true,
            'maintainAspectRatio' => false,
            'animation' => [
                'duration' => 800,
                'easing' => 'easeOutQuart',
            ],
            'plugins' => [
                'legend' => [
                    'display' => false,
                ],
                'tooltip' => [
                    'padding' => 12,
                    'cornerRadius' => 8,
                ],
            ],
            'scales' => [
                'y' => [
                    'beginAtZero' => true,
                    'suggestedMax' => 5,
                    'grid' => [
                        'color' => 'rgba(148, 163, 184, 0.12)',
                        'borderDash' => [3, 3],
                        'drawBorder' => false,
                    ],
                    'border' => ['display' => false],
                    'ticks' => [
                        'stepSize' => 1,
                        'precision' => 0,
                        'padding' => 8,
                    ],
                ],
                'x' => [
                    'grid' => [
                        'display' => false,
                        'drawBorder' => false,
                    ],
                    'border' => ['display' => false],
                    'ticks' => [
                        'padding' => 8,
                    ],
                ],
            ],
        ];
    }
}
