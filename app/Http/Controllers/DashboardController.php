<?php

namespace App\Http\Controllers;

use App\Models\ActivityLogs;
use App\Models\Announcement;
use App\Models\DaftarMetro;
use App\Models\DataInventory;
use App\Models\EndUserLog;
use App\Models\MetroFollowUpReminder;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Inertia\Inertia;
use Inertia\Response;

class DashboardController extends Controller
{
    public function index(Request $request): Response
    {
        $period = (string) $request->input('period', 'this_month');
        $forceRefresh = $request->boolean('refresh');
        $now = Carbon::now('Asia/Jakarta');

        if ($forceRefresh) {
            Cache::forget('react_dashboard_inventory');
            Cache::forget("react_dashboard_metro_chart_{$period}");
            Cache::forget('react_dashboard_log_dist_' . $now->format('Y'));
            Cache::forget('react_dashboard_summary');
        }

        $inventory = Cache::remember('react_dashboard_inventory', 300, function () {
            return [
                [
                    'key' => 'juniper',
                    'label' => 'Juniper MX204',
                    'value' => (int) (DataInventory::where(function ($q) {
                        $q->where('nama_perangkat', 'LIKE', '%JuniperMX204%')
                            ->orWhere('nama_perangkat', 'LIKE', '%Juniper%MX204%')
                            ->orWhere('nama_perangkat', 'LIKE', '%Juniper MX204%');
                    })->sum('jumlah_perangkat') ?? 0),
                    'unit' => 'Unit',
                    'description' => 'Total Unit Core Router',
                    'color' => 'blue',
                ],
                [
                    'key' => 'sfp10g',
                    'label' => 'SFP 10G',
                    'value' => (int) (DataInventory::where('kategori_perangkat', 'LIKE', '%SFP%10G%')->sum('jumlah_perangkat') ?? 0),
                    'unit' => 'Pcs',
                    'description' => 'Modul Optic 10G SFP+',
                    'color' => 'emerald',
                ],
                [
                    'key' => 'qsfp40g',
                    'label' => 'QSFP 40G',
                    'value' => (int) (DataInventory::where('kategori_perangkat', 'LIKE', '%QSFP40G%')->sum('jumlah_perangkat') ?? 0),
                    'unit' => 'Pcs',
                    'description' => 'Modul High-Speed 40G',
                    'color' => 'rose',
                ],
                [
                    'key' => 'qsfp100g_lr4',
                    'label' => 'QSFP100G LR4',
                    'value' => (int) (DataInventory::where('kategori_perangkat', 'LIKE', '%QSFP100G%-%LR4')->sum('jumlah_perangkat') ?? 0),
                    'unit' => 'Pcs',
                    'description' => 'Optic 100G Long Range 10km',
                    'color' => 'amber',
                ],
                [
                    'key' => 'qsfp100g_cwdm4',
                    'label' => 'QSFP100G CWDM4',
                    'value' => (int) (DataInventory::where('kategori_perangkat', 'LIKE', '%QSFP100G%-%CWDM4')->sum('jumlah_perangkat') ?? 0),
                    'unit' => 'Pcs',
                    'description' => 'Optic 100G CWDM4 2km Link',
                    'color' => 'cyan',
                ],
                [
                    'key' => 'patch_core',
                    'label' => 'Kabel Patch Core',
                    'value' => (int) (DataInventory::where('kategori_perangkat', 'LIKE', '%Kabel Patch Core%')->sum('jumlah_perangkat') ?? 0),
                    'unit' => 'Pcs',
                    'description' => 'Kabel Fiber Optic Patchcord',
                    'color' => 'violet',
                ],
            ];
        });

        // Period options for Metro-E outage chart (includes Lifetime + all historical months)
        $periodOptions = [
            ['value' => 'this_month', 'label' => 'Bulan Ini (' . $now->translatedFormat('M Y') . ')'],
            ['value' => 'this_year', 'label' => 'Sepanjang Tahun ' . $now->format('Y')],
            ['value' => 'lifetime', 'label' => 'Semua Waktu (Lifetime)'],
        ];

        $earliestRaw = ActivityLogs::whereNotNull('time_start')->min('time_start');
        $earliestMonth = $earliestRaw
            ? Carbon::parse($earliestRaw, 'Asia/Jakarta')->startOfMonth()
            : $now->copy()->subMonths(6)->startOfMonth();
        $minStart = $now->copy()->subMonths(6)->startOfMonth();
        if ($earliestMonth->gt($minStart)) {
            $earliestMonth = $minStart;
        }

        // Add past years if historical data spans earlier years
        for ($y = $now->year - 1; $y >= $earliestMonth->year; $y--) {
            $periodOptions[] = [
                'value' => "year_{$y}",
                'label' => "Sepanjang Tahun {$y}",
            ];
        }

        // Add every past month down to earliest record (capped at 60 months for clean UX)
        $cursor = $now->copy()->subMonth()->startOfMonth();
        $monthsAdded = 0;
        while ($cursor->gte($earliestMonth) && $monthsAdded < 60) {
            $periodOptions[] = [
                'value' => $cursor->format('Y-m'),
                'label' => $cursor->translatedFormat('F Y'),
            ];
            $cursor->subMonth();
            $monthsAdded++;
        }

        // Metro-E outage chart (cached 5 min per period, using range query so DB indexes can be used!)
        $metroOutageChart = Cache::remember("react_dashboard_metro_chart_{$period}", 300, function () use ($period, $now) {
            $query = ActivityLogs::query()
                ->where('issue_category', 'Metro-E')
                ->whereNotNull('nama_metro')
                ->where('nama_metro', '!=', '');

            if ($period === 'lifetime') {
                // No date filter — full lifetime history
            } elseif ($period === 'this_year') {
                $start = $now->copy()->startOfYear()->toDateTimeString();
                $end = $now->copy()->endOfYear()->toDateTimeString();
                $query->whereBetween('time_start', [$start, $end]);
            } elseif (preg_match('/^year_(\d{4})$/', $period, $m)) {
                $yr = Carbon::createFromDate((int) $m[1], 1, 1, 'Asia/Jakarta');
                $query->whereBetween('time_start', [
                    $yr->copy()->startOfYear()->toDateTimeString(),
                    $yr->copy()->endOfYear()->toDateTimeString(),
                ]);
            } elseif ($period === 'this_month' || $period === '') {
                $start = $now->copy()->startOfMonth()->toDateTimeString();
                $end = $now->copy()->endOfMonth()->toDateTimeString();
                $query->whereBetween('time_start', [$start, $end]);
            } elseif (preg_match('/^\d{4}-\d{2}$/', $period)) {
                $date = Carbon::createFromFormat('Y-m', $period, 'Asia/Jakarta');
                $query->whereBetween('time_start', [
                    $date->copy()->startOfMonth()->toDateTimeString(),
                    $date->copy()->endOfMonth()->toDateTimeString(),
                ]);
            }

            $rows = $query
                ->selectRaw('TRIM(nama_metro) as name, COUNT(*) as total')
                ->groupBy('name')
                ->orderByDesc('total')
                ->get();

            $merged = [];
            foreach ($rows as $row) {
                $canonical = ActivityLogs::normalizeNamaMetro($row->name) ?: trim((string) $row->name);
                if ($canonical === '') {
                    continue;
                }
                $key = mb_strtolower($canonical);
                if (! isset($merged[$key])) {
                    $merged[$key] = ['name' => $canonical, 'total' => 0];
                }
                $merged[$key]['total'] += (int) $row->total;
            }

            usort($merged, fn (array $a, array $b) => $b['total'] <=> $a['total']);

            return array_slice(array_values($merged), 0, 15);
        });

        // Log category & status distribution (single grouped query, cached 5 min)
        $year = $now->format('Y');
        $logDistribution = Cache::remember("react_dashboard_log_dist_{$year}", 300, function () use ($now) {
            $start = $now->copy()->startOfYear()->toDateTimeString();
            $end = $now->copy()->endOfYear()->toDateTimeString();

            $rows = ActivityLogs::query()
                ->whereBetween('time_start', [$start, $end])
                ->whereIn('issue_category', ['Metro-E', 'IPLC/Upstream', 'Trial'])
                ->selectRaw("issue_category, CASE WHEN status_report = 'Closed' THEN 'Closed' ELSE 'Open' END as status_group, COUNT(*) as total")
                ->groupBy('issue_category', 'status_group')
                ->get();

            $metroE = (int) ($rows->first(fn ($r) => $r->issue_category === 'Metro-E' && $r->status_group === 'Closed')->total ?? 0);
            $iplc = (int) ($rows->first(fn ($r) => $r->issue_category === 'IPLC/Upstream' && $r->status_group === 'Closed')->total ?? 0);
            $trial = (int) ($rows->first(fn ($r) => $r->issue_category === 'Trial' && $r->status_group === 'Open')->total ?? 0);

            $result = [];
            if ($metroE > 0) {
                $result[] = ['name' => 'Metro-E (Closed)', 'value' => $metroE, 'color' => '#10b981'];
            }
            if ($iplc > 0) {
                $result[] = ['name' => 'IPLC/Upstream (Closed)', 'value' => $iplc, 'color' => '#3b82f6'];
            }
            if ($trial > 0) {
                $result[] = ['name' => 'Trial (Open)', 'value' => $trial, 'color' => '#f59e0b'];
            }

            return $result;
        });

        $summary = Cache::remember('react_dashboard_summary', 120, function () {
            return [
                'open_reseller_logs' => ActivityLogs::where('status_report', '!=', 'Closed')->count(),
                'open_enduser_logs' => EndUserLog::where('status_kendala', '!=', 'Closed')->count(),
                'open_metro_reminders' => MetroFollowUpReminder::where('status', 'open')->count(),
                'total_metro_links' => DaftarMetro::count(),
            ];
        });

        $userId = $request->user()?->id;
        $unreadAnnouncements = $userId
            ? Announcement::query()
                ->visiblePopup()
                ->unreadBy($userId)
                ->latest('published_at')
                ->latest('id')
                ->limit(5)
                ->get(['id', 'title', 'version', 'type', 'content', 'published_at'])
                ->map(fn (Announcement $row) => [
                    'id' => $row->id,
                    'title' => $row->title,
                    'version' => $row->version,
                    'type' => $row->type,
                    'content' => $row->content,
                    'published_at' => $row->published_at?->translatedFormat('d F Y'),
                ])
                ->values()
                ->all()
            : [];

        return Inertia::render('Dashboard', [
            'inventory' => $inventory,
            'metroOutageChart' => $metroOutageChart,
            'logDistribution' => $logDistribution,
            'period' => $period,
            'periodOptions' => $periodOptions,
            'summary' => $summary,
            'currentYear' => $year,
            'refreshedAt' => $now->format('H:i:s') . ' WIB',
            'unreadAnnouncements' => $unreadAnnouncements,
        ]);
    }
}
