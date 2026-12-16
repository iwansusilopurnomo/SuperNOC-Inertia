<?php

namespace App\Http\Controllers\ClientManagement;

use App\Http\Controllers\Controller;
use App\Models\DaftarMetro;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Inertia\Inertia;
use Inertia\Response;

class DaftarMetroController extends Controller
{
    public function index(Request $request): Response
    {
        $search = trim((string) $request->input('search', ''));
        $metro = (string) $request->input('metro', '');
        $status = (string) $request->input('status', '');
        $perPage = min(200, max(10, (int) $request->input('per_page', 10)));

        $query = DaftarMetro::query();

        if ($search !== '') {
            $query->where(function ($q) use ($search) {
                $q->where('nama_pelanggan', 'like', "%{$search}%")
                    ->orWhere('nama_metro', 'like', "%{$search}%")
                    ->orWhere('site_metro', 'like', "%{$search}%")
                    ->orWhere('id_metro', 'like', "%{$search}%")
                    ->orWhere('nama_sales', 'like', "%{$search}%");
            });
        }

        if ($metro !== '') {
            $known = DaftarMetro::getKnownMetros();
            if (isset($known[$metro])) {
                $patterns = $known[$metro]['search'];
                $query->where(function ($q) use ($patterns, $metro) {
                    $q->where('nama_metro', $metro);
                    foreach ($patterns as $pattern) {
                        $q->orWhere('nama_metro', 'like', $pattern);
                    }
                });
            } else {
                $query->where('nama_metro', 'like', "%{$metro}%");
            }
        }

        if ($status !== '') {
            $query->where('status_metro', $status);
        }

        $records = $query
            ->orderByDesc('id')
            ->paginate($perPage)
            ->withQueryString();

        return Inertia::render('ClientManagement/DaftarMetros', [
            'records' => $records,
            'knownMetros' => array_keys(DaftarMetro::getKnownMetros()),
            'filters' => [
                'search' => $search,
                'metro' => $metro,
                'status' => $status,
                'per_page' => $perPage,
            ],
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        DaftarMetro::create($this->validatePayload($request));
        Cache::forget('react_dashboard_summary');
        return back()->with('success', 'Data metro berhasil ditambahkan.');
    }

    public function update(Request $request, DaftarMetro $daftarMetro): RedirectResponse
    {
        $daftarMetro->update($this->validatePayload($request));
        return back()->with('success', 'Data metro berhasil diperbarui.');
    }

    public function destroy(DaftarMetro $daftarMetro): RedirectResponse
    {
        $daftarMetro->delete();
        Cache::forget('react_dashboard_summary');
        return back()->with('success', 'Data metro berhasil dihapus.');
    }

    public function bulkDestroy(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'ids' => ['required', 'array', 'min:1'],
            'ids.*' => ['integer'],
        ]);

        $deleted = DaftarMetro::whereIn('id', $validated['ids'])->delete();
        Cache::forget('react_dashboard_summary');
        return back()->with('success', "{$deleted} data metro berhasil dihapus.");
    }

    private function validatePayload(Request $request): array
    {
        $validated = $request->validate([
            'nama_pelanggan' => ['required', 'string', 'max:255'],
            'nama_metro' => ['required', 'string', 'max:255'],
            'site_metro' => ['required', 'string', 'max:255'],
            'status_metro' => ['required', 'string', 'max:100'],
            'kapasitas_metro' => ['required', 'string', 'max:100'],
            'id_metro' => ['required', 'string', 'max:255'],
            'nama_sales' => ['required', 'string', 'max:255'],
            'aktivasi_metro' => ['required', 'string', 'max:100'],
            'alamat_originate' => ['required', 'string'],
            'alamat_terminate' => ['required', 'string'],
        ]);

        $validated['nama_metro'] = DaftarMetro::normalizeNamaMetro($validated['nama_metro']);
        return $validated;
    }
}
