<?php

namespace App\Http\Controllers\DataCenter;

use App\Http\Controllers\Controller;
use App\Models\DataOTB;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class DataOtbController extends Controller
{
    public function index(Request $request): Response
    {
        $search = trim((string) $request->input('search', ''));
        $namaRack = (string) $request->input('nama_rack', '');
        $jenisPerangkat = (string) $request->input('jenis_perangkat', '');
        $lokasiOtb = (string) $request->input('lokasi_otb', '');
        $perPage = (int) $request->input('per_page', 10);
        if (! in_array($perPage, [10, 25, 50, 200], true)) {
            $perPage = 10;
        }

        $query = DataOTB::query();

        if ($search !== '') {
            $query->where(function ($q) use ($search) {
                $q->where('nama_otb', 'like', "%{$search}%")
                    ->orWhere('nama_rack', 'like', "%{$search}%")
                    ->orWhere('kabel_otb', 'like', "%{$search}%")
                    ->orWhere('lokasi_otb', 'like', "%{$search}%")
                    ->orWhere('vendor_perangkat', 'like', "%{$search}%")
                    ->orWhere('jenis_perangkat', 'like', "%{$search}%")
                    ->orWhere('tipe_perangkat', 'like', "%{$search}%")
                    ->orWhere('sn_perangkat', 'like', "%{$search}%");
            });
        }

        if ($namaRack !== '') {
            $query->whereJsonContains('nama_rack', $namaRack);
        }
        if ($jenisPerangkat !== '') {
            $query->where('jenis_perangkat', $jenisPerangkat);
        }
        if ($lokasiOtb !== '') {
            $query->where('lokasi_otb', $lokasiOtb);
        }

        $records = $query
            ->orderByDesc('created_at')
            ->orderByDesc('id')
            ->paginate($perPage)
            ->withQueryString();

        $racks = DataOTB::query()
            ->pluck('nama_rack')
            ->flatten()
            ->unique()
            ->filter()
            ->sort()
            ->values()
            ->all();

        return Inertia::render('DataCenter/DataOtbs', [
            'records' => $records,
            'filters' => [
                'search' => $search,
                'nama_rack' => $namaRack,
                'jenis_perangkat' => $jenisPerangkat,
                'lokasi_otb' => $lokasiOtb,
                'per_page' => $perPage,
            ],
            'filterOptions' => [
                'racks' => $racks,
                'types' => DataOTB::query()->whereNotNull('jenis_perangkat')->distinct()->orderBy('jenis_perangkat')->pluck('jenis_perangkat')->values()->all(),
                'locations' => DataOTB::query()->whereNotNull('lokasi_otb')->distinct()->orderBy('lokasi_otb')->pluck('lokasi_otb')->values()->all(),
            ],
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $this->validatePayload($request);
        DataOTB::create($validated);

        return back()->with('success', 'Data OTB berhasil ditambahkan.');
    }

    public function update(Request $request, DataOTB $dataOtb): RedirectResponse
    {
        $validated = $this->validatePayload($request);
        $dataOtb->update($validated);

        return back()->with('success', 'Data OTB berhasil diperbarui.');
    }

    public function destroy(DataOTB $dataOtb): RedirectResponse
    {
        $dataOtb->delete();

        return back()->with('success', 'Data OTB berhasil dihapus.');
    }

    public function bulkDestroy(Request $request): RedirectResponse
    {
        $ids = $request->validate([
            'ids' => ['required', 'array', 'min:1'],
            'ids.*' => ['integer'],
        ])['ids'];

        DataOTB::whereIn('id', $ids)->delete();

        return back()->with('success', count($ids) . ' data OTB berhasil dihapus.');
    }

    private function validatePayload(Request $request): array
    {
        return $request->validate([
            'lokasi_otb' => ['required', 'in:IDC-3D,Cyber APJII'],
            'nama_rack' => ['required', 'array', 'min:1'],
            'nama_rack.*' => ['string', 'max:100'],
            'nama_otb' => ['required', 'string', 'max:255'],
            'kapasitas_otb' => ['required', 'integer', 'min:0'],
            'terpakai_otb' => ['required', 'integer', 'min:0'],
            'kabel_otb' => ['nullable', 'string', 'max:255'],
            'vendor_perangkat' => ['nullable', 'string', 'max:255'],
            'jenis_perangkat' => ['nullable', 'in:Switch,OTB,ODF,Cassette,Patch Panel'],
            'tipe_perangkat' => ['nullable', 'string', 'max:255'],
            'sn_perangkat' => ['nullable', 'string', 'max:255'],
            'tanggal_perangkat' => ['nullable', 'date'],
        ]);
    }
}
