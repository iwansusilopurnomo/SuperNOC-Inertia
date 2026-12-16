<?php

namespace App\Http\Controllers\ClientManagement;

use App\Http\Controllers\Controller;
use App\Models\EndUserLog;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Inertia\Inertia;
use Inertia\Response;
use Spatie\SimpleExcel\SimpleExcelWriter;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

class EndUserLogController extends Controller
{
    public function index(Request $request): Response
    {
        $perPage = min(200, max(10, (int) $request->input('per_page', 10)));

        $logs = $this->buildFilteredQuery($request)
            ->orderByDesc('time_start')
            ->orderByDesc('id')
            ->paginate($perPage)
            ->withQueryString();

        return Inertia::render('ClientManagement/EndUserLogs', [
            'logs' => $logs,
            'popOptions' => ['Tangerang', 'Kebumen', 'Karanganyar', 'Palur'],
            'kendalaOptions' => [
                'Internet Down',
                'Internet Lambat',
                'Intermittent',
                'Request Konfigurasi',
                'Aktivasi',
                'Lainnya',
            ],
            'mediaOptions' => ['Modem', 'Radio', 'HTB'],
            'filters' => [
                'search' => trim((string) $request->input('search', '')),
                'status' => (string) $request->input('status', ''),
                'nama_pop' => (string) $request->input('nama_pop', ''),
                'kendala_enduser' => (string) $request->input('kendala_enduser', ''),
                'from' => (string) $request->input('from', ''),
                'until' => (string) $request->input('until', ''),
                'per_page' => $perPage,
            ],
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        EndUserLog::create($this->validatePayload($request));
        Cache::forget('react_dashboard_summary');
        return back()->with('success', 'End User log berhasil ditambahkan.');
    }

    public function update(Request $request, EndUserLog $endUserLog): RedirectResponse
    {
        $endUserLog->update($this->validatePayload($request));
        Cache::forget('react_dashboard_summary');
        return back()->with('success', 'End User log berhasil diperbarui.');
    }

    public function destroy(EndUserLog $endUserLog): RedirectResponse
    {
        $endUserLog->delete();
        Cache::forget('react_dashboard_summary');
        return back()->with('success', 'End User log berhasil dihapus.');
    }

    public function bulkDestroy(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'ids' => ['required', 'array', 'min:1'],
            'ids.*' => ['integer'],
        ]);

        $deleted = EndUserLog::whereIn('id', $validated['ids'])->delete();
        Cache::forget('react_dashboard_summary');
        return back()->with('success', "{$deleted} end user log berhasil dihapus.");
    }

    public function exportExcel(Request $request): BinaryFileResponse
    {
        $records = $this->buildFilteredQuery($request)
            ->orderByDesc('time_start')
            ->limit(1000)
            ->get();

        $extract = function ($value): string {
            if (! is_array($value)) return (string) ($value ?? '');
            $parts = [];
            foreach ($value as $row) {
                if (is_array($row)) {
                    $scalar = array_values(array_filter($row, fn ($v) => ! is_array($v)));
                    if (! empty($scalar)) $parts[] = (string) $scalar[0];
                } else {
                    $parts[] = (string) $row;
                }
            }
            return implode(', ', $parts);
        };

        $rows = $records->map(fn ($item) => [
            'Nama End User' => (string) ($item->nama_enduser ?? ''),
            'Nama POP' => (string) ($item->nama_pop ?? ''),
            'Daerah' => (string) ($item->nama_daerah ?? ''),
            'Kendala' => (string) ($item->kendala_enduser ?? ''),
            'Media' => (string) ($item->media_enduser ?? ''),
            'Detail Kendala' => (string) ($item->detail_kendala ?? ''),
            'Waktu Mulai' => $item->time_start?->format('Y-m-d H:i:s') ?? '',
            'Waktu Selesai' => $item->time_resolved?->format('Y-m-d H:i:s') ?? '',
            'Durasi (Menit)' => (string) ($item->duration ?? ''),
            'Detail Perbaikan' => (string) ($item->detail_perbaikan ?? ''),
            'Analisa Kendala' => (string) ($item->analisa_kendala ?? ''),
            'Nama Router' => $extract($item->nama_router),
            'IP Router' => $extract($item->ip_router),
            'Detail Perubahan' => $extract($item->detail_perubahan),
            'Nama NOC' => $extract($item->nama_noc),
            'Status' => (string) ($item->status_kendala ?? ''),
        ])->toArray();

        $fileName = 'end-user-logs-' . now()->format('Y-m-d-His') . '.xlsx';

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

    private function buildFilteredQuery(Request $request): Builder
    {
        $search = trim((string) $request->input('search', ''));
        $status = (string) $request->input('status', '');
        $pop = (string) $request->input('nama_pop', '');
        $kendala = (string) $request->input('kendala_enduser', '');
        $from = (string) $request->input('from', '');
        $until = (string) $request->input('until', '');

        $query = EndUserLog::query();

        if ($search !== '') {
            $query->where(function ($q) use ($search) {
                $q->where('nama_enduser', 'like', "%{$search}%")
                    ->orWhere('nama_pop', 'like', "%{$search}%")
                    ->orWhere('nama_daerah', 'like', "%{$search}%")
                    ->orWhere('kendala_enduser', 'like', "%{$search}%")
                    ->orWhere('detail_kendala', 'like', "%{$search}%");
            });
        }
        if ($status !== '') {
            $query->where('status_kendala', $status);
        }
        if ($pop !== '') {
            $query->where('nama_pop', $pop);
        }
        if ($kendala !== '') {
            $query->where('kendala_enduser', $kendala);
        }
        if ($from !== '') {
            $query->whereDate('time_start', '>=', $from);
        }
        if ($until !== '') {
            $query->whereDate('time_start', '<=', $until);
        }

        return $query;
    }

    private function validatePayload(Request $request): array
    {
        $validated = $request->validate([
            'nama_enduser' => ['required', 'string', 'max:255'],
            'nama_pop' => ['nullable', 'string', 'max:255'],
            'nama_daerah' => ['nullable', 'string', 'max:255'],
            'kendala_enduser' => ['required', 'string', 'max:255'],
            'media_enduser' => ['nullable', 'string', 'max:100'],
            'detail_kendala' => ['nullable', 'string'],
            'time_start' => ['required', 'date'],
            'time_resolved' => ['nullable', 'date'],
            'has_change' => ['boolean'],
            'nama_router' => ['nullable', 'array'],
            'nama_router.*' => ['nullable', 'string', 'max:255'],
            'ip_router' => ['nullable', 'array'],
            'ip_router.*' => ['nullable', 'string', 'max:255'],
            'detail_perubahan' => ['nullable', 'array'],
            'detail_perubahan.*' => ['nullable', 'string', 'max:500'],
            'nama_noc' => ['nullable', 'string', 'max:255'],
            'detail_perbaikan' => ['nullable', 'string'],
            'analisa_kendala' => ['nullable', 'string'],
            'status_kendala' => ['required', 'in:Open,Closed'],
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

        return $validated;
    }
}
