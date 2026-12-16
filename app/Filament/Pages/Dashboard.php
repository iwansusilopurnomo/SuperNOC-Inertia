<?php

namespace App\Filament\Pages;

use Filament\Pages\Dashboard as BaseDashboard;

class Dashboard extends BaseDashboard
{
    protected static ?string $title = 'Dashboard';

    /**
     * Define responsive grid columns for dashboard widgets.
     * On desktop (lg+), 3 columns allow a 2:1 ratio for wide bar chart vs side doughnut chart.
     */
    public function getColumns(): int | array
    {
        return [
            'default' => 1,
            'md' => 2,
            'lg' => 3,
            'xl' => 3,
        ];
    }
}
