<?php

namespace App\Http\Controllers\RequestList;

use App\Http\Controllers\Controller;
use App\Models\KunjunganPerusahaan;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class KunjunganPerusahaanController extends Controller
{
    public function index(Request $request): Response
    {
        $search = trim((string) $request->input('search', ''));
        $dariTanggal = (string) $request->input('dari_tanggal', '');
        $sampaiTanggal = (string) $request->input('sampai_tanggal', '');
        $bulan = (string) $request->input('bulan', '');
        $tahun = (string) $request->input('tahun', '');
        $perPage = (int) $request->input('per_page', 10);
        if (! in_array($perPage, [10, 25, 50, 200], true)) {
            $perPage = 10;
        }

        $query = KunjunganPerusahaan::query();

        if ($search !== '') {
            $query->where(function ($q) use ($search) {
                $q->where('nama_teknisi', 'like', "%{$search}%")
                    ->orWhere('nama_perusahaan', 'like', "%{$search}%")
                    ->orWhere('tujuan_kunjungan', 'like', "%{$search}%")
                    ->orWhere('pic_perusahaan', 'like', "%{$search}%")
                    ->orWhere('keterangan_kunjungan', 'like', "%{$search}%");
            });
        }

        if ($dariTanggal !== '') {
            $query->whereDate('tanggal_kunjungan', '>=', $dariTanggal);
        }
        if ($sampaiTanggal !== '') {
            $query->whereDate('tanggal_kunjungan', '<=', $sampaiTanggal);
        }
        if ($bulan !== '') {
            $query->whereMonth('tanggal_kunjungan', (int) $bulan);
        }
        if ($tahun !== '') {
            $query->whereYear('tanggal_kunjungan', (int) $tahun);
        }

        $records = $query
            ->orderByDesc('tanggal_kunjungan')
            ->orderByDesc('id')
            ->paginate($perPage)
            ->withQueryString();

        return Inertia::render('RequestList/KunjunganPerusahaans', [
            'records' => $records,
            'filters' => [
                'search' => $search,
                'dari_tanggal' => $dariTanggal,
                'sampai_tanggal' => $sampaiTanggal,
                'bulan' => $bulan,
                'tahun' => $tahun,
                'per_page' => $perPage,
            ],
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $this->validatePayload($request);
        KunjunganPerusahaan::create($validated);

        return back()->with('success', 'Data Kunjungan Perusahaan berhasil ditambahkan.');
    }

    public function update(Request $request, KunjunganPerusahaan $kunjunganPerusahaan): RedirectResponse
    {
        $validated = $this->validatePayload($request);
        $kunjunganPerusahaan->update($validated);

        return back()->with('success', 'Data Kunjungan Perusahaan berhasil diperbarui.');
    }

    public function destroy(KunjunganPerusahaan $kunjunganPerusahaan): RedirectResponse
    {
        $kunjunganPerusahaan->delete();

        return back()->with('success', 'Data Kunjungan Perusahaan berhasil dihapus.');
    }

    public function bulkDestroy(Request $request): RedirectResponse
    {
        $ids = $request->validate([
            'ids' => ['required', 'array', 'min:1'],
            'ids.*' => ['integer'],
        ])['ids'];

        KunjunganPerusahaan::whereIn('id', $ids)->delete();

        return back()->with('success', count($ids) . ' data Kunjungan Perusahaan berhasil dihapus.');
    }

    private function validatePayload(Request $request): array
    {
        return $request->validate([
            'nama_teknisi' => ['required', 'string', 'max:255'],
            'nama_perusahaan' => ['required', 'string', 'max:255'],
            'tujuan_kunjungan' => ['required', 'string', 'max:500'],
            'tanggal_kunjungan' => ['required', 'date'],
            'pic_perusahaan' => ['required', 'string', 'max:255'],
            'keterangan_kunjungan' => ['required', 'string'],
            'paraf_teknisi' => ['required', 'string'],
            'paraf_pic' => ['required', 'string'],
        ]);
    }
}
