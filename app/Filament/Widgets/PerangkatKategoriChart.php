<?php

namespace App\Filament\Widgets;

use App\Models\ActivityLogs;
use Filament\Widgets\ChartWidget;
use Illuminate\Support\Carbon;

class PerangkatKategoriChart extends ChartWidget
{
    protected static ?int $sort = 0;

    /**
     * Spans 1 out of 3 columns on desktop, placing it alongside PerangkatStatusChart.
     */
    protected int | string | array $columnSpan = [
        'default' => 'full',
        'md' => 1,
        'lg' => 1,
    ];

    protected ?string $maxHeight = '290px';

    protected ?string $heading = 'Distribusi Kategori & Status Log';

    public function getDescription(): ?string
    {
        $tahun = Carbon::now('Asia/Jakarta')->format('Y');

        return "Komposisi log Closed (Metro-E, IPLC) & Open (Trial) periode {$tahun}.";
    }

    protected function getData(): array
    {
        $now = Carbon::now('Asia/Jakarta');
        $tahunSekarang = $now->format('Y');

        $baseQuery = ActivityLogs::whereRaw("strftime('%Y', time_start) = ?", [$tahunSekarang]);

        $metroE = (clone $baseQuery)->where('issue_category', 'Metro-E')
            ->where('status_report', 'Closed')
            ->count();

        $iplc = (clone $baseQuery)->where('issue_category', 'IPLC/Upstream')
            ->where('status_report', 'Closed')
            ->count();

        $trial = (clone $baseQuery)->where('issue_category', 'Trial')
            ->where('status_report', '!=', 'Closed')
            ->count();

        $data = [];
        $colors = [];

        if ($metroE > 0) {
            $data['Metro-E (Closed)'] = $metroE;
            $colors[] = '#10b981'; // Emerald
        }

        if ($iplc > 0) {
            $data['IPLC/Upstream (Closed)'] = $iplc;
            $colors[] = '#3b82f6'; // Indigo/Blue
        }

        if ($trial > 0) {
            $data['Trial (Open)'] = $trial;
            $colors[] = '#f59e0b'; // Amber
        }

        if (empty($data)) {
            $data['Belum Ada Insiden'] = 1;
            $colors[] = '#94a3b8';
        }

        return [
            'datasets' => [
                [
                    'label' => 'Total Record ' . $tahunSekarang,
                    'data' => array_values($data),
                    'backgroundColor' => $colors,
                    'borderColor' => 'transparent',
                    'borderWidth' => 0,
                    'borderRadius' => 4,
                    'spacing' => 3,
                ],
            ],
            'labels' => array_keys($data),
        ];
    }

    protected function getType(): string
    {
        return 'doughnut';
    }

    protected function getOptions(): array
    {
        return [
            'responsive' => true,
            'maintainAspectRatio' => false,
            'cutout' => '72%',
            'animation' => [
                'animateRotate' => true,
                'animateScale' => true,
                'duration' => 800,
            ],
            'plugins' => [
                'legend' => [
                    'display' => true,
                    'position' => 'bottom',
                    'labels' => [
                        'usePointStyle' => true,
                        'pointStyle' => 'circle',
                        'padding' => 16,
                        'boxWidth' => 8,
                        'boxHeight' => 8,
                    ],
                ],
                'tooltip' => [
                    'padding' => 10,
                    'cornerRadius' => 8,
                ],
            ],
        ];
    }
}