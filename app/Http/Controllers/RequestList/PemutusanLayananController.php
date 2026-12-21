<?php

namespace App\Http\Controllers\RequestList;

use App\Http\Controllers\Controller;
use App\Models\DaftarVendor;
use App\Models\PemutusanLayananPelanggan;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Inertia\Inertia;
use Inertia\Response;

class PemutusanLayananController extends Controller
{
    public function index(Request $request): Response
    {
        $search = trim((string) $request->input('search', ''));
        $perPage = (int) $request->input('per_page', 10);
        if (! in_array($perPage, [10, 25, 50, 100], true)) {
            $perPage = 10;
        }

        $query = PemutusanLayananPelanggan::query()
            ->with(['vendorTujuan:id,nama_vendor', 'vendorLayanan:id,nama_vendor']);

        if ($search !== '') {
            $query->where(function ($q) use ($search) {
                $q->where('nama_pelanggan', 'like', "%{$search}%")
                    ->orWhere('jenis_layanan', 'like', "%{$search}%")
                    ->orWhere('lokasi_pemasangan', 'like', "%{$search}%")
                    ->orWhere('sid_pelanggan', 'like', "%{$search}%")
                    ->orWhere('alasan', 'like', "%{$search}%")
                    ->orWhereHas('vendorTujuan', fn ($sub) => $sub->where('nama_vendor', 'like', "%{$search}%"))
                    ->orWhereHas('vendorLayanan', fn ($sub) => $sub->where('nama_vendor', 'like', "%{$search}%"));
            });
        }

        $records = $query
            ->orderByDesc('created_at')
            ->orderByDesc('id')
            ->paginate($perPage)
            ->withQueryString();

        $vendors = DaftarVendor::query()
            ->orderBy('nama_vendor')
            ->get(['id', 'nama_vendor']);

        return Inertia::render('RequestList/PemutusanLayanans', [
            'records' => $records,
            'vendors' => $vendors,
            'filters' => [
                'search' => $search,
                'per_page' => $perPage,
            ],
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $this->validatePayload($request);
        $validated['hal'] = $validated['hal'] ?? 'Permohonan Pemutusan Layanan';
        $validated['tempat_surat'] = $validated['tempat_surat'] ?? 'Sukoharjo';
        $validated['tanggal_surat'] = $validated['tanggal_surat'] ?? now()->toDateString();

        if (empty(trim((string) ($validated['no_surat'] ?? '')))) {
            $validated['no_surat'] = $this->generateNoSurat($validated['tanggal_surat']);
        }

        PemutusanLayananPelanggan::create($validated);

        return back()->with('success', 'Form Pemutusan Layanan berhasil dibuat.');
    }

    public function update(Request $request, PemutusanLayananPelanggan $pemutusanLayanan): RedirectResponse
    {
        $validated = $this->validatePayload($request);
        if (empty(trim((string) ($validated['no_surat'] ?? '')))) {
            unset($validated['no_surat']);
        }
        $pemutusanLayanan->update($validated);

        return back()->with('success', 'Data Pemutusan Layanan berhasil diperbarui.');
    }

    public function destroy(PemutusanLayananPelanggan $pemutusanLayanan): RedirectResponse
    {
        $pemutusanLayanan->delete();

        return back()->with('success', 'Data Pemutusan Layanan berhasil dihapus.');
    }

    public function bulkDestroy(Request $request): RedirectResponse
    {
        $ids = $request->validate([
            'ids' => ['required', 'array', 'min:1'],
            'ids.*' => ['integer'],
        ])['ids'];

        PemutusanLayananPelanggan::whereIn('id', $ids)->delete();

        return back()->with('success', count($ids) . ' data Pemutusan Layanan berhasil dihapus.');
    }

    private function generateNoSurat(string $tanggalSurat): string
    {
        $romanMonths = ['I', 'II', 'III', 'IV', 'V', 'VI', 'VII', 'VIII', 'IX', 'X', 'XI', 'XII'];
        $date = Carbon::parse($tanggalSurat);
        $nextNumber = ((int) PemutusanLayananPelanggan::max('id')) + 1;
        $romanMonth = $romanMonths[$date->month - 1];

        return sprintf('%03d/SPL-GMDP/%s/%d', $nextNumber, $romanMonth, $date->year);
    }

    private function validatePayload(Request $request): array
    {
        return $request->validate([
            'no_surat' => ['nullable', 'string', 'max:255'],
            'hal' => ['nullable', 'string', 'max:255'],
            'tempat_surat' => ['nullable', 'string', 'max:255'],
            'tanggal_surat' => ['nullable', 'date'],
            'vendor_tujuan_id' => ['required', 'integer', 'exists:daftar_vendors,id'],
            'vendor_layanan_id' => ['required', 'integer', 'exists:daftar_vendors,id'],
            'nama_pelanggan' => ['required', 'string', 'max:255'],
            'nama_pemohon' => ['required', 'string', 'max:255'],
            'jabatan_pemohon' => ['required', 'string', 'max:255'],
            'perusahaan_pemohon' => ['required', 'string', 'max:255'],
            'telp_pemohon' => ['required', 'string', 'max:100'],
            'alamat_pemohon' => ['required', 'string'],
            'jenis_layanan' => ['required', 'string', 'max:255'],
            'kecepatan' => ['required', 'string', 'max:100'],
            'tanggal_terminate' => ['required', 'date'],
            'alasan' => ['required', 'string', 'max:500'],
            'lokasi_pemasangan' => ['required', 'string', 'max:500'],
            'sid_pelanggan' => ['nullable', 'string', 'max:255'],
            'note' => ['nullable', 'string'],
        ]);
    }
}
