<?php

namespace App\Http\Controllers\DataCenter;

use App\Http\Controllers\Controller;
use App\Models\GoodsIn;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class GoodsInController extends Controller
{
    public function index(Request $request): Response
    {
        $search = trim((string) $request->input('search', ''));
        $namaPelanggan = (string) $request->input('nama_pelanggan', '');
        $jenisPerangkat = (string) $request->input('jenis_perangkat', '');
        $rackPerangkat = (string) $request->input('rack_perangkat', '');
        $vendorPerangkat = (string) $request->input('vendor_perangkat', '');
        $statusPerangkat = (string) $request->input('status_perangkat', '');
        $perPage = (int) $request->input('per_page', 10);
        if (! in_array($perPage, [10, 25, 50, 200], true)) {
            $perPage = 10;
        }

        $query = GoodsIn::query();

        if ($search !== '') {
            $query->where(function ($q) use ($search) {
                $q->where('nama_pelanggan', 'like', "%{$search}%")
                    ->orWhere('vendor_perangkat', 'like', "%{$search}%")
                    ->orWhere('jenis_perangkat', 'like', "%{$search}%")
                    ->orWhere('tipe_perangkat', 'like', "%{$search}%")
                    ->orWhere('sn_perangkat', 'like', "%{$search}%")
                    ->orWhere('items', 'like', "%{$search}%")
                    ->orWhere('dc_perangkat', 'like', "%{$search}%")
                    ->orWhere('status_perangkat', 'like', "%{$search}%")
                    ->orWhere('deskripsi_perangkat', 'like', "%{$search}%");
            });
        }

        if ($namaPelanggan !== '') {
            $query->where('nama_pelanggan', $namaPelanggan);
        }
        if ($jenisPerangkat !== '') {
            $query->where('jenis_perangkat', $jenisPerangkat);
        }
        if ($rackPerangkat !== '') {
            $query->whereJsonContains('rack_perangkat', $rackPerangkat);
        }
        if ($vendorPerangkat !== '') {
            $query->where('vendor_perangkat', $vendorPerangkat);
        }
        if ($statusPerangkat !== '') {
            $query->where('status_perangkat', $statusPerangkat);
        }

        $records = $query
            ->orderByDesc('tanggal_perangkat')
            ->orderByDesc('id')
            ->paginate($perPage)
            ->withQueryString();

        $racks = GoodsIn::query()
            ->pluck('rack_perangkat')
            ->flatten()
            ->unique()
            ->filter()
            ->sort()
            ->values()
            ->all();

        return Inertia::render('DataCenter/GoodsIns', [
            'records' => $records,
            'filters' => [
                'search' => $search,
                'nama_pelanggan' => $namaPelanggan,
                'jenis_perangkat' => $jenisPerangkat,
                'rack_perangkat' => $rackPerangkat,
                'vendor_perangkat' => $vendorPerangkat,
                'status_perangkat' => $statusPerangkat,
                'per_page' => $perPage,
            ],
            'filterOptions' => [
                'customers' => GoodsIn::query()->whereNotNull('nama_pelanggan')->distinct()->orderBy('nama_pelanggan')->pluck('nama_pelanggan')->values()->all(),
                'types' => GoodsIn::query()->whereNotNull('jenis_perangkat')->distinct()->orderBy('jenis_perangkat')->pluck('jenis_perangkat')->values()->all(),
                'racks' => $racks,
                'vendors' => GoodsIn::query()->whereNotNull('vendor_perangkat')->distinct()->orderBy('vendor_perangkat')->pluck('vendor_perangkat')->values()->all(),
            ],
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $this->validatePayload($request);
        GoodsIn::create($validated);

        return back()->with('success', 'Surat masuk barang (Goods In) berhasil ditambahkan.');
    }

    public function update(Request $request, GoodsIn $goodsIn): RedirectResponse
    {
        $validated = $this->validatePayload($request);
        $goodsIn->update($validated);

        return back()->with('success', 'Data Goods In berhasil diperbarui.');
    }

    public function destroy(GoodsIn $goodsIn): RedirectResponse
    {
        $goodsIn->delete();

        return back()->with('success', 'Data Goods In berhasil dihapus.');
    }

    public function bulkDestroy(Request $request): RedirectResponse
    {
        $ids = $request->validate([
            'ids' => ['required', 'array', 'min:1'],
            'ids.*' => ['integer'],
        ])['ids'];

        GoodsIn::whereIn('id', $ids)->delete();

        return back()->with('success', count($ids) . ' data Goods In berhasil dihapus.');
    }

    private function validatePayload(Request $request): array
    {
        $validated = $request->validate([
            'nama_pelanggan' => ['required', 'string', 'max:255'],
            'items' => ['required', 'array', 'min:1'],
            'items.*.vendor_perangkat' => ['required', 'string', 'max:255'],
            'items.*.jenis_perangkat' => ['required', 'in:Router,Switch,Server'],
            'items.*.tipe_perangkat' => ['required', 'string', 'max:255'],
            'items.*.sn_perangkat' => ['required', 'string', 'max:255'],
            'items.*.jumlah' => ['nullable', 'integer', 'min:1'],
            'tanggal_perangkat' => ['required', 'date'],
            'dc_perangkat' => ['required', 'in:IDC-3D,Cyber APJII,Equinix'],
            'rack_perangkat' => ['required', 'array', 'min:1'],
            'rack_perangkat.*' => ['string', 'max:100'],
            'sfp_perangkat' => ['required', 'in:Pelanggan,GMDP'],
            'pc_perangkat' => ['required', 'in:Pelanggan,GMDP'],
            'owner_perangkat' => ['required', 'in:Pelanggan,GMDP'],
            'status_perangkat' => ['required', 'in:Pending,Disetujui,Selesai,Dismantle'],
            'deskripsi_perangkat' => ['nullable', 'string'],
        ]);

        $normalizedItems = collect($validated['items'])->map(fn ($item) => [
            'vendor_perangkat' => trim((string) $item['vendor_perangkat']),
            'jenis_perangkat' => trim((string) $item['jenis_perangkat']),
            'tipe_perangkat' => trim((string) $item['tipe_perangkat']),
            'sn_perangkat' => trim((string) $item['sn_perangkat']),
            'jumlah' => max(1, (int) ($item['jumlah'] ?? 1)),
        ])->values()->all();

        $first = $normalizedItems[0];

        return [
            'nama_pelanggan' => $validated['nama_pelanggan'],
            'vendor_perangkat' => $first['vendor_perangkat'],
            'jenis_perangkat' => $first['jenis_perangkat'],
            'tipe_perangkat' => $first['tipe_perangkat'],
            'sn_perangkat' => $first['sn_perangkat'],
            'items' => $normalizedItems,
            'tanggal_perangkat' => $validated['tanggal_perangkat'],
            'dc_perangkat' => $validated['dc_perangkat'],
            'rack_perangkat' => $validated['rack_perangkat'],
            'sfp_perangkat' => $validated['sfp_perangkat'],
            'pc_perangkat' => $validated['pc_perangkat'],
            'owner_perangkat' => $validated['owner_perangkat'],
            'status_perangkat' => $validated['status_perangkat'],
            'deskripsi_perangkat' => $validated['deskripsi_perangkat'] ?? null,
        ];
    }
}
