<?php

namespace App\Http\Controllers\ClientManagement;

use App\Http\Controllers\Controller;
use App\Models\ActivityLogs;
use App\Models\DaftarAktivasiClient;
use App\Models\Reseller;
use App\Services\ResellerSyncService;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Inertia\Inertia;
use Inertia\Response;
use Spatie\SimpleExcel\SimpleExcelReader;
use Spatie\SimpleExcel\SimpleExcelWriter;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

class ActivityLogController extends Controller
{
    public function searchResellers(Request $request, ResellerSyncService $syncService): JsonResponse
    {
        $syncService->syncIfStale();

        $q = trim((string) $request->input('q', ''));
        $query = Reseller::query()->select(['code', 'name', 'full_name']);

        if ($q !== '') {
            $query->where(function ($builder) use ($q) {
                $builder->where('full_name', 'like', "%{$q}%")
                    ->orWhere('name', 'like', "%{$q}%")
                    ->orWhere('code', 'like', "%{$q}%");
            });
        }

        $options = $query
            ->orderBy('name')
            ->limit(25)
            ->get()
            ->map(fn ($item) => [
                'value' => $item->full_name ?: $item->name,
                'label' => $item->full_name ?: $item->name,
                'code' => $item->code,
            ])
            ->filter(fn ($opt) => ! empty($opt['value']))
            ->values()
            ->all();

        return response()->json(['options' => $options]);
    }

    public function index(Request $request): Response
    {
        $year = $request->input('year') ? (int) $request->input('year') : null;
        $perPage = min(300, max(10, (int) $request->input('per_page', 10)));

        $cacheKey = 'react_activity_log_month_counts_' . ($year ?? 'all');
        $monthCounts = Cache::remember($cacheKey, 60, function () use ($year) {
            $driver = DB::connection()->getDriverName();
            $monthExpr = $driver === 'sqlite'
                ? "CAST(strftime('%m', time_start) AS INTEGER)"
                : 'MONTH(time_start)';

            $query = ActivityLogs::query()->whereNotNull('time_start');
            if ($year) {
                $query->whereBetween('time_start', ["{$year}-01-01 00:00:00", "{$year}-12-31 23:59:59"]);
            }

            $grouped = $query
                ->selectRaw("{$monthExpr} as m, COUNT(*) as total")
                ->groupBy('m')
                ->pluck('total', 'm')
                ->all();

            $counts = ['all' => array_sum($grouped)];
            for ($m = 1; $m <= 12; $m++) {
                $counts[(string) $m] = (int) ($grouped[$m] ?? 0);
            }

            return $counts;
        });

        $logs = $this->buildFilteredQuery($request)
            ->orderByDesc('time_start')
            ->orderByDesc('id')
            ->paginate($perPage)
            ->withQueryString();

        $years = Cache::remember('react_activity_log_years', 300, function () {
            $driver = DB::connection()->getDriverName();
            $yearExpr = $driver === 'sqlite' ? "strftime('%Y', time_start)" : 'YEAR(time_start)';
            return ActivityLogs::query()
                ->whereNotNull('time_start')
                ->selectRaw("DISTINCT {$yearExpr} as y")
                ->orderByDesc('y')
                ->pluck('y')
                ->filter()
                ->map(fn ($y) => (int) $y)
                ->values()
                ->all();
        });

        return Inertia::render('ClientManagement/ActivityLogs', [
            'logs' => $logs,
            'monthCounts' => $monthCounts,
            'years' => $years,
            'knownMetros' => array_keys(ActivityLogs::getKnownMetros()),
            'categories' => [
                'Helpdesk',
                'Metro-E',
                'Internal',
                'Problem GMDP',
                'Problem DatakomNAP',
                'Trial',
                'Upgrade',
                'Downgrade',
                'Aktivasi',
                'IPLC/Upstream',
            ],
            'filters' => [
                'search' => trim((string) $request->input('search', '')),
                'month' => (string) $request->input('month', 'all'),
                'year' => $year ? (string) $year : '',
                'category' => (string) $request->input('category', ''),
                'nama_metro' => (string) $request->input('nama_metro', ''),
                'status' => (string) $request->input('status', ''),
                'from' => (string) $request->input('from', ''),
                'until' => (string) $request->input('until', ''),
                'per_page' => $perPage,
            ],
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $this->validatePayload($request);
        $activityLog = ActivityLogs::create($data);
        $extraMsg = $this->syncAktivasiIfNeeded($activityLog);
        $this->bustCaches();

        return back()->with('success', 'Activity log berhasil ditambahkan.' . ($extraMsg ? ' ' . $extraMsg : ''));
    }

    public function update(Request $request, ActivityLogs $activityLog): RedirectResponse
    {
        $data = $this->validatePayload($request);
        $activityLog->update($data);
        $extraMsg = $this->syncAktivasiIfNeeded($activityLog);
        $this->bustCaches();

        return back()->with('success', 'Activity log berhasil diperbarui.' . ($extraMsg ? ' ' . $extraMsg : ''));
    }

    public function destroy(ActivityLogs $activityLog): RedirectResponse
    {
        $activityLog->delete();
        $this->bustCaches();

        return back()->with('success', 'Activity log berhasil dihapus.');
    }

    public function bulkDestroy(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'ids' => ['required', 'array', 'min:1'],
            'ids.*' => ['integer'],
        ]);

        $deleted = ActivityLogs::whereIn('id', $validated['ids'])->delete();
        $this->bustCaches();

        return back()->with('success', "{$deleted} activity log berhasil dihapus.");
    }

    public function exportExcel(Request $request): BinaryFileResponse
    {
        $records = $this->buildFilteredQuery($request)
            ->orderByDesc('time_start')
            ->limit(1000)
            ->get();

        $extract = fn ($val) => $this->extractRepeater($val);

        $rows = $records->map(fn ($item) => [
            'Nama Pelanggan' => (string) ($item->nama_pelanggan ?? ''),
            'Nomor Ticket' => (string) ($item->nomor_ticket ?? ''),
            'Kategori' => (string) ($item->issue_category ?? ''),
            'Deskripsi Kendala' => (string) ($item->issue_description ?? ''),
            'Waktu Mulai' => $item->time_start?->format('Y-m-d H:i:s') ?? '',
            'Waktu Selesai' => $item->time_resolved?->format('Y-m-d H:i:s') ?? '',
            'Durasi (Menit)' => (string) ($item->duration ?? ''),
            'Waktu RFO Vendor Dikirim' => $item->rfo_sent_at?->format('Y-m-d H:i:s') ?? '',
            'Tindakan Perbaikan' => (string) ($item->action_repair ?? ''),
            'Analisa Kendala' => $extract($item->analysis),
            'Nama Router' => $extract($item->nama_router),
            'IP Router' => $extract($item->ip_router),
            'Detail Perubahan' => $extract($item->detail_perubahan),
            'Nama NOC' => $extract($item->nama_noc),
            'Nama Metro' => preg_replace('/iforte/i', 'iForte', $extract($item->nama_metro)),
            'Site Metro' => $extract($item->site_metro),
            'Status' => match ($item->status_report) {
                'Closed' => 'Closed',
                'Open' => 'Open',
                default => ucfirst($extract($item->status_report)),
            },
        ])->toArray();

        $fileName = 'daily-report-' . now()->format('Y-m-d-His') . '.xlsx';

        return $this->downloadXlsx($rows, $fileName);
    }

    public function exportMetroKendala(Request $request): BinaryFileResponse|RedirectResponse
    {
        $metro = (string) $request->input('nama_metro', 'all');
        $defaultBulan = max(1, min(12, (int) $request->input('bulan', now()->month)));
        $defaultTahun = (int) $request->input('tahun', now()->year);

        $bulanMulai = max(1, min(12, (int) $request->input('bulan_mulai', $defaultBulan)));
        $tahunMulai = (int) $request->input('tahun_mulai', $defaultTahun);
        $bulanSelesai = max(1, min(12, (int) $request->input('bulan_selesai', $defaultBulan)));
        $tahunSelesai = (int) $request->input('tahun_selesai', $defaultTahun);

        $start = Carbon::create($tahunMulai, $bulanMulai, 1, 0, 0, 0);
        $end = Carbon::create($tahunSelesai, $bulanSelesai, 1, 0, 0, 0)->endOfMonth();

        if ($start->gt($end)) {
            [$bulanMulai, $bulanSelesai] = [$bulanSelesai, $bulanMulai];
            [$tahunMulai, $tahunSelesai] = [$tahunSelesai, $tahunMulai];
            $start = Carbon::create($tahunMulai, $bulanMulai, 1, 0, 0, 0);
            $end = Carbon::create($tahunSelesai, $bulanSelesai, 1, 0, 0, 0)->endOfMonth();
        }

        $query = ActivityLogs::query()->where(function (Builder $q) {
            $q->where('issue_category', 'Metro-E')
                ->orWhere('issue_category', 'like', '%metro%');
        });

        $metroLabel = ($metro === 'all' || $metro === '') ? 'Semua-Metro' : $metro;

        if ($metro !== '' && $metro !== 'all') {
            $this->applyMetroFilter($query, $metro);
        }

        $query->whereBetween('time_start', [$start->toDateTimeString(), $end->toDateTimeString()])
            ->orderBy('time_start', 'asc');

        $records = $query->get();

        $monthNames = [
            1 => 'Januari', 2 => 'Februari', 3 => 'Maret', 4 => 'April',
            5 => 'Mei', 6 => 'Juni', 7 => 'Juli', 8 => 'Agustus',
            9 => 'September', 10 => 'Oktober', 11 => 'November', 12 => 'Desember',
        ];
        $startLabel = ($monthNames[$bulanMulai] ?? "Bulan-{$bulanMulai}") . " {$tahunMulai}";
        $endLabel = ($monthNames[$bulanSelesai] ?? "Bulan-{$bulanSelesai}") . " {$tahunSelesai}";
        $isSameMonth = $bulanMulai === $bulanSelesai && $tahunMulai === $tahunSelesai;
        $periodText = $isSameMonth ? $startLabel : "{$startLabel} s/d {$endLabel}";

        if ($records->isEmpty()) {
            return back()->with('error', "Tidak ada data kendala Metro-E untuk {$metroLabel} pada periode {$periodText}.");
        }

        $extract = fn ($val) => $this->extractRepeater($val);

        $totalDuration = 0;
        $rows = $records->values()->map(function ($item, $idx) use ($extract, &$totalDuration) {
            $duration = $item->duration !== null ? (int) $item->duration : null;
            if ($duration === null && $item->time_start && $item->time_resolved) {
                $duration = (int) floor($item->time_start->diffInSeconds($item->time_resolved) / 60);
            }
            if ($duration !== null && $duration > 0) {
                $totalDuration += $duration;
            }

            return [
                'No' => $idx + 1,
                'Nama Pelanggan' => (string) ($item->nama_pelanggan ?? ''),
                'Nomor Ticket' => (string) ($item->nomor_ticket ?? ''),
                'Kategori' => (string) ($item->issue_category ?? ''),
                'Nama Metro' => ActivityLogs::normalizeNamaMetro($item->nama_metro) ?: (string) ($item->nama_metro ?? ''),
                'Site Metro' => $extract($item->site_metro),
                'Deskripsi Kendala' => (string) ($item->issue_description ?? ''),
                'Waktu Mulai' => $item->time_start?->format('Y-m-d H:i:s') ?? '',
                'Waktu Selesai' => $item->time_resolved?->format('Y-m-d H:i:s') ?? '',
                'Durasi (Menit)' => $duration ?? '',
                'Waktu RFO Vendor Dikirim' => $item->rfo_sent_at?->format('Y-m-d H:i:s') ?? '',
                'Tindakan Perbaikan' => (string) ($item->action_repair ?? ''),
                'Analisa Kendala' => $extract($item->analysis),
                'Nama Router' => $extract($item->nama_router),
                'IP Router' => $extract($item->ip_router),
                'Detail Perubahan' => $extract($item->detail_perubahan),
                'Nama NOC' => $extract($item->nama_noc),
                'Status' => $item->status_report ?? '',
            ];
        })->toArray();

        $rows[] = [
            'No' => '',
            'Nama Pelanggan' => 'TOTAL DURASI',
            'Nomor Ticket' => $records->count() . ' kejadian',
            'Kategori' => '',
            'Nama Metro' => $metroLabel,
            'Site Metro' => '',
            'Deskripsi Kendala' => 'Total: ' . $this->formatDurationText($totalDuration),
            'Waktu Mulai' => $start->format('Y-m-d'),
            'Waktu Selesai' => $end->format('Y-m-d'),
            'Durasi (Menit)' => $totalDuration,
            'Waktu RFO Vendor Dikirim' => '',
            'Tindakan Perbaikan' => '',
            'Analisa Kendala' => '',
            'Nama Router' => '',
            'IP Router' => '',
            'Detail Perubahan' => '',
            'Nama NOC' => '',
            'Status' => '',
        ];

        $periodSlug = $isSameMonth
            ? Str::slug($startLabel)
            : Str::slug($startLabel) . '-sd-' . Str::slug($endLabel);

        $fileName = 'kendala-metro-' . Str::slug($metroLabel) . "-{$periodSlug}.xlsx";

        return $this->downloadXlsx($rows, $fileName);
    }

    private function formatDurationText(int $minutes): string
    {
        if ($minutes < 60) {
            return "{$minutes} menit";
        }
        $hours = intdiv($minutes, 60);
        $restMinutes = $minutes % 60;
        if ($hours < 24) {
            return $restMinutes > 0 ? "{$hours} jam {$restMinutes} menit" : "{$hours} jam";
        }
        $days = intdiv($hours, 24);
        $restHours = $hours % 24;
        $parts = ["{$days} hari"];
        if ($restHours > 0) {
            $parts[] = "{$restHours} jam";
        }
        if ($restMinutes > 0) {
            $parts[] = "{$restMinutes} menit";
        }
        return implode(' ', $parts);
    }

    public function downloadImportTemplate(): BinaryFileResponse
    {
        $exampleRows = [
            [
                'Nama Pelanggan' => 'PT Contoh Pelanggan',
                'Nomor Ticket' => 'TK-202612-001',
                'Kategori' => 'Metro-E',
                'Deskripsi Kendala' => 'Link down pada interface utama',
                'Waktu Mulai' => '2026-12-16 08:00:00',
                'Waktu Selesai' => '2026-12-16 08:45:00',
                'Waktu RFO Vendor Dikirim' => '2026-12-16 09:00:00',
                'Tindakan Perbaikan' => 'Koordinasi vendor dan reroute jalur backup',
                'Analisa Kendala' => 'FO cut di ruas jalur utama',
                'Nama NOC' => 'Iwan Susilo',
                'Nama Router' => 'Core-R1, Dist-R2',
                'IP Router' => '10.10.10.1, 10.10.10.2',
                'Detail Perubahan' => 'Shift trafik ke jalur backup',
                'Nama Metro' => 'iForte',
                'Site Metro' => 'Jakarta',
                'Status' => 'Closed',
            ],
        ];

        return $this->downloadXlsx($exampleRows, 'template-import-activity-logs.xlsx');
    }

    private function downloadXlsx(array $rows, string $fileName): BinaryFileResponse
    {
        $tmpPath = storage_path('app/private/' . Str::uuid() . '.xlsx');
        if (! is_dir(dirname($tmpPath))) {
            mkdir(dirname($tmpPath), 0755, true);
        }

        SimpleExcelWriter::create($tmpPath, 'xlsx')
            ->addRows($rows)
            ->close();

        return response()->download($tmpPath, $fileName, [
            'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
        ])->deleteFileAfterSend(true);
    }

    public function importExcel(Request $request): RedirectResponse
    {
        $request->validate([
            'file' => ['required', 'file', 'mimes:xlsx,xls,csv', 'max:20480'],
        ]);

        $stored = $request->file('file')->store('imports', 'local');
        $path = Storage::disk('local')->path($stored);

        $toRepeater = function ($value, string $key) {
            if ($value === null || $value === '') return null;
            return collect(explode(',', (string) $value))
                ->map(fn ($v) => trim($v))
                ->filter()
                ->map(fn ($v) => [$key => $v])
                ->values()
                ->toArray();
        };

        $toStr = function ($value) {
            if ($value === null || $value === '') return null;
            if ($value instanceof \DateTimeInterface) return $value->format('Y-m-d H:i:s');
            return trim((string) $value);
        };

        $toDate = function ($value) {
            if ($value === null || $value === '') return null;
            if ($value instanceof \DateTimeInterface) return Carbon::instance($value);
            $val = trim(preg_replace('/\s+/', ' ', (string) $value));
            try {
                return Carbon::parse($val);
            } catch (\Throwable) {
                try {
                    return Carbon::parse(trim(preg_replace('/\s*(AM|PM)\s*$/i', '', $val)));
                } catch (\Throwable) {
                    return null;
                }
            }
        };

        $imported = 0;
        $failed = 0;

        try {
            $rows = SimpleExcelReader::create($path)->getRows();
            foreach ($rows as $row) {
                try {
                    $namaRouter = $toRepeater($row['Nama Router'] ?? null, 'nama_router');
                    $ipRouter = $toRepeater($row['IP Router'] ?? null, 'ip_router');
                    $detailPerubahan = $toRepeater($row['Detail Perubahan'] ?? null, 'detail_perubahan');
                    $rawTicket = $row['Nomor Ticket'] ?? ($row['Nomor Ticker'] ?? null);
                    $nomorTicket = is_numeric($rawTicket) ? number_format((float) $rawTicket, 0, '', '') : $toStr($rawTicket);
                    $timeStart = $toDate($row['Waktu Mulai'] ?? null);
                    $timeResolved = $toDate($row['Waktu Selesai'] ?? null);
                    $rfoSentAt = $toDate($row['Waktu RFO Vendor Dikirim'] ?? ($row['RFO Vendor Dikirim'] ?? null));
                    $duration = ($timeStart && $timeResolved) ? (int) floor($timeStart->diffInSeconds($timeResolved) / 60) : null;

                    $payload = [
                        'nama_pelanggan' => $toStr($row['Nama Pelanggan'] ?? null),
                        'nomor_ticket' => $nomorTicket,
                        'issue_category' => $toStr($row['Kategori'] ?? null),
                        'issue_description' => $toStr($row['Deskripsi Kendala'] ?? null),
                        'time_start' => $timeStart,
                        'time_resolved' => $timeResolved,
                        'rfo_sent_at' => $rfoSentAt,
                        'duration' => $duration,
                        'action_repair' => $toStr($row['Tindakan Perbaikan'] ?? null),
                        'analysis' => $toStr($row['Analisa Kendala'] ?? null),
                        'nama_noc' => $toStr($row['Nama NOC'] ?? null),
                        'nama_router' => $namaRouter,
                        'ip_router' => $ipRouter,
                        'detail_perubahan' => $detailPerubahan,
                        'has_change' => ! empty($namaRouter) || ! empty($ipRouter) || ! empty($detailPerubahan),
                        'nama_metro' => ActivityLogs::normalizeNamaMetro($toStr($row['Nama Metro'] ?? null)),
                        'site_metro' => $toStr($row['Site Metro'] ?? null),
                        'status_report' => $toStr($row['Status'] ?? null),
                    ];

                    if ($nomorTicket !== null) {
                        ActivityLogs::updateOrCreate(['nomor_ticket' => $nomorTicket], $payload);
                    } else {
                        ActivityLogs::create($payload);
                    }
                    $imported++;
                } catch (\Throwable) {
                    $failed++;
                }
            }
        } finally {
            Storage::disk('local')->delete($stored);
        }

        $this->bustCaches();

        if ($failed > 0 && $imported === 0) {
            return back()->with('error', "Import gagal ({$failed} baris bermasalah).");
        }

        return back()->with('success', "{$imported} data berhasil diimport" . ($failed > 0 ? ", {$failed} baris gagal." : '.'));
    }

    private function buildFilteredQuery(Request $request): Builder
    {
        $search = trim((string) $request->input('search', ''));
        $month = (string) $request->input('month', 'all');
        $year = $request->input('year') ? (int) $request->input('year') : null;
        $category = (string) $request->input('category', '');
        $namaMetro = (string) $request->input('nama_metro', '');
        $status = (string) $request->input('status', '');
        $from = (string) $request->input('from', '');
        $until = (string) $request->input('until', '');

        $query = ActivityLogs::query();

        if ($year) {
            $query->whereBetween('time_start', ["{$year}-01-01 00:00:00", "{$year}-12-31 23:59:59"]);
        }

        if ($month !== 'all' && is_numeric($month) && (int) $month >= 1 && (int) $month <= 12) {
            $m = str_pad((string) (int) $month, 2, '0', STR_PAD_LEFT);
            if ($year) {
                $start = Carbon::create($year, (int) $month, 1, 0, 0, 0);
                $query->whereBetween('time_start', [$start->toDateTimeString(), $start->copy()->endOfMonth()->toDateTimeString()]);
            } else {
                $driver = DB::connection()->getDriverName();
                if ($driver === 'sqlite') {
                    $query->whereRaw("strftime('%m', time_start) = ?", [$m]);
                } else {
                    $query->whereMonth('time_start', (int) $month);
                }
            }
        }

        if ($from !== '') {
            $query->whereDate('time_start', '>=', $from);
        }
        if ($until !== '') {
            $query->whereDate('time_start', '<=', $until);
        }

        if ($search !== '') {
            $like = "%{$search}%";
            $query->where(function ($q) use ($search, $like) {
                $q->where('nama_pelanggan', 'like', $like)
                    ->orWhere('issue_category', 'like', $like)
                    ->orWhere('issue_description', 'like', $like)
                    ->orWhere('nama_metro', 'like', $like)
                    ->orWhere('site_metro', 'like', $like)
                    ->orWhere('nomor_ticket', 'like', $like)
                    ->orWhere('status_report', 'like', $like)
                    ->orWhere('type', 'like', $like)
                    ->orWhere('nama_noc', 'like', $like)
                    ->orWhere('nama_router', 'like', $like)
                    ->orWhere('ip_router', 'like', $like)
                    ->orWhere('detail_perubahan', 'like', $like)
                    ->orWhere('action_repair', 'like', $like)
                    ->orWhere('analysis', 'like', $like)
                    ->orWhere('time_start', 'like', $like)
                    ->orWhere('time_resolved', 'like', $like)
                    ->orWhere('rfo_sent_at', 'like', $like);

                if (ctype_digit($search)) {
                    $q->orWhere('id', (int) $search);
                }
            });
        }

        if ($category !== '') {
            $query->where('issue_category', $category);
        }

        if ($namaMetro !== '') {
            $this->applyMetroFilter($query, $namaMetro);
        }

        if ($status !== '') {
            $query->where('status_report', $status);
        }

        return $query;
    }

    private function applyMetroFilter(Builder $query, string $metro): void
    {
        $known = ActivityLogs::getKnownMetros();
        if (isset($known[$metro])) {
            $patterns = $known[$metro]['search'];
            $query->where(function (Builder $q) use ($patterns, $metro) {
                $q->where('nama_metro', $metro);
                foreach ($patterns as $pattern) {
                    $q->orWhere('nama_metro', 'like', $pattern);
                }
            });
        } else {
            $query->where('nama_metro', 'like', "%{$metro}%");
        }
    }

    private function extractRepeater($value): string
    {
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
    }

    private function syncAktivasiIfNeeded(ActivityLogs $activityLog): ?string
    {
        if ($activityLog->issue_category !== 'Aktivasi') {
            return null;
        }

        $exists = DaftarAktivasiClient::where('nama_pelanggan', $activityLog->nama_pelanggan)->exists();
        if (! $exists) {
            DaftarAktivasiClient::create([
                'nama_pelanggan' => $activityLog->nama_pelanggan,
                'nama_layanan' => 'Internet',
                'kapasitas_layanan' => '10 Mbps',
                'vlan_id' => '100',
                'nama_metro' => $activityLog->nama_metro ?? null,
                'site_metro' => $activityLog->site_metro ?? null,
                'activation_date' => $activityLog->time_start ?? now(),
                'keterangan_lainnya' => 'Aktivasi dari Activity Log',
            ]);

            return 'Data Aktivasi Client juga otomatis dibuat.';
        }

        return null;
    }

    private function validatePayload(Request $request): array
    {
        $validated = $request->validate([
            'nama_pelanggan' => ['required', 'string', 'max:255'],
            'issue_category' => ['required', 'string', 'max:100'],
            'issue_description' => ['required', 'string'],
            'time_start' => ['required', 'date'],
            'time_resolved' => ['nullable', 'date'],
            'rfo_sent_at' => ['nullable', 'date'],
            'has_change' => ['boolean'],
            'nama_router' => ['nullable', 'array'],
            'nama_router.*' => ['nullable', 'string', 'max:255'],
            'ip_router' => ['nullable', 'array'],
            'ip_router.*' => ['nullable', 'string', 'max:255'],
            'detail_perubahan' => ['nullable', 'array'],
            'detail_perubahan.*' => ['nullable', 'string', 'max:500'],
            'nama_noc' => ['nullable', 'string', 'max:255'],
            'action_repair' => ['nullable', 'string'],
            'analysis' => ['nullable', 'string'],
            'nama_metro' => ['nullable', 'string', 'max:255'],
            'site_metro' => ['nullable', 'string', 'max:255'],
            'status_report' => ['required', 'in:Open,Closed'],
            'nomor_ticket' => ['nullable', 'string', 'max:255'],
        ]);

        $hasChange = (bool) ($validated['has_change'] ?? false);
        $validated['has_change'] = $hasChange;

        if ($hasChange) {
            $validated['nama_router'] = collect($validated['nama_router'] ?? [])
                ->map(fn ($v) => trim((string) $v))
                ->filter()
                ->map(fn ($v) => ['nama_router' => $v])
                ->values()
                ->all();
            $validated['ip_router'] = collect($validated['ip_router'] ?? [])
                ->map(fn ($v) => trim((string) $v))
                ->filter()
                ->map(fn ($v) => ['ip_router' => $v])
                ->values()
                ->all();
            $validated['detail_perubahan'] = collect($validated['detail_perubahan'] ?? [])
                ->map(fn ($v) => trim((string) $v))
                ->filter()
                ->map(fn ($v) => ['detail_perubahan' => $v])
                ->values()
                ->all();
        } else {
            $validated['nama_router'] = [];
            $validated['ip_router'] = [];
            $validated['detail_perubahan'] = [];
        }

        if (isset($validated['nama_noc']) && is_string($validated['nama_noc'])) {
            $validated['nama_noc'] = array_values(array_filter(array_map('trim', explode(',', $validated['nama_noc']))));
        }

        if (isset($validated['analysis']) && is_string($validated['analysis'])) {
            $validated['analysis'] = $validated['analysis'] !== '' ? [$validated['analysis']] : [];
        }

        if (! empty($validated['nama_metro'])) {
            $validated['nama_metro'] = ActivityLogs::normalizeNamaMetro($validated['nama_metro']);
        }

        return $validated;
    }

    private function bustCaches(): void
    {
        Cache::forget('react_activity_log_month_counts_all');
        Cache::forget('react_activity_log_month_counts_' . now()->year);
        Cache::forget('react_dashboard_summary');
        Cache::forget('react_dashboard_metro_chart_this_month');
        Cache::forget('react_dashboard_metro_chart_this_year');
        Cache::forget('react_dashboard_log_dist_' . now()->year);
    }
}
