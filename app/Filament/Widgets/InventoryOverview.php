<?php

namespace App\Filament\Widgets;

use App\Filament\Resources\DataInventories\DataInventoryResource;
use App\Models\DataInventory;
use Filament\Widgets\StatsOverviewWidget as BaseWidget;
use Filament\Widgets\StatsOverviewWidget\Stat;
use Illuminate\Support\Facades\Cache;

class InventoryOverview extends BaseWidget
{
    protected static ?int $sort = -3;

    protected int | string | array $columnSpan = 'full';

    protected ?string $pollingInterval = '30s';

    protected ?string $heading = 'Overview Inventaris Jaringan';

    protected ?string $description = 'Ketersediaan stok unit core router dan modul transceiver optic data center.';

    /**
     * Display in balanced 3-column rows (3 cards on row 1, 3 cards on row 2)
     * avoiding awkward 4+2 staggered cards.
     */
    protected int | array | null $columns = 3;

    protected function getStats(): array
    {
        $statsData = Cache::remember('inventory_stats_overview', 3600, function () {
            return [
                'juniper' => DataInventory::where(function ($q) {
                        $q->where('nama_perangkat', 'LIKE', '%JuniperMX204%')
                          ->orWhere('nama_perangkat', 'LIKE', '%Juniper%MX204%')
                          ->orWhere('nama_perangkat', 'LIKE', '%Juniper MX204%');
                    })->sum('jumlah_perangkat') ?? 0,
                'sfp10g' => DataInventory::where('kategori_perangkat', 'LIKE', '%SFP%10G%')->sum('jumlah_perangkat') ?? 0,
                'qsfp40g' => DataInventory::where('kategori_perangkat', 'LIKE', '%QSFP40G%')->sum('jumlah_perangkat') ?? 0,
                'qsfp100g_lr4' => DataInventory::where('kategori_perangkat', 'LIKE', '%QSFP100G%-%LR4')->sum('jumlah_perangkat') ?? 0,
                'qsfp100g_cwdm4' => DataInventory::where('kategori_perangkat', 'LIKE', '%QSFP100G%-%CWDM4')->sum('jumlah_perangkat') ?? 0,
                'patch_core' => DataInventory::where('kategori_perangkat', 'LIKE', '%Kabel Patch Core%')->sum('jumlah_perangkat') ?? 0,
            ];
        });

        $inventoryUrl = DataInventoryResource::getUrl('index');

        return [
            Stat::make('Juniper MX204', number_format($statsData['juniper']) . ' Unit')
                ->description('Total Unit Core Router')
                ->descriptionIcon('heroicon-m-cpu-chip')
                ->chart([8, 10, 12, 12, 14, 13, max(1, (int)$statsData['juniper'])])
                ->color('primary')
                ->url($inventoryUrl),

            Stat::make('SFP 10G', number_format($statsData['sfp10g']) . ' Pcs')
                ->description('Modul Optic 10G SFP+')
                ->descriptionIcon('heroicon-m-check-badge')
                ->chart([10, 15, 12, 20, 18, 25, max(1, (int)$statsData['sfp10g'])])
                ->color('success')
                ->url($inventoryUrl),

            Stat::make('QSFP 40G', number_format($statsData['qsfp40g']) . ' Pcs')
                ->description('Modul High-Speed 40G')
                ->descriptionIcon('heroicon-m-arrows-pointing-out')
                ->chart([5, 8, 10, 7, 10, 15, max(1, (int)$statsData['qsfp40g'])])
                ->color('danger')
                ->url($inventoryUrl),

            Stat::make('QSFP100G LR4', number_format($statsData['qsfp100g_lr4']) . ' Pcs')
                ->description('Optic 100G Long Range 10km')
                ->descriptionIcon('heroicon-m-globe-alt')
                ->chart([2, 4, 6, 8, 10, 12, max(1, (int)$statsData['qsfp100g_lr4'])])
                ->color('warning')
                ->url($inventoryUrl),

            Stat::make('QSFP100G CWDM4', number_format($statsData['qsfp100g_cwdm4']) . ' Pcs')
                ->description('Optic 100G CWDM4 2km Link')
                ->descriptionIcon('heroicon-m-arrows-right-left')
                ->chart([3, 6, 9, 12, 15, 18, max(1, (int)$statsData['qsfp100g_cwdm4'])])
                ->color('info')
                ->url($inventoryUrl),

            Stat::make('Kabel Patch Core', number_format($statsData['patch_core']) . ' Pcs')
                ->description('Kabel Fiber Optic Patchcord')
                ->descriptionIcon('heroicon-m-link')
                ->chart([20, 35, 30, 48, 45, 60, max(1, (int)$statsData['patch_core'])])
                ->color('success')
                ->url($inventoryUrl),
        ];
    }
}