<?php

namespace App\Http\Controllers\DataCenter;

use App\Http\Controllers\Controller;
use App\Models\GoodsIn;
use App\Models\GoodsOut;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class GoodsOutController extends Controller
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

        $query = GoodsOut::query();

        if ($search !== '') {
            $query->where(function ($q) use ($search) {
                $q->where('nama_pelanggan', 'like', "%{$search}%")
                    ->orWhere('vendor_perangkat', 'like', "%{$search}%")
                    ->orWhere('jenis_perangkat', 'like', "%{$search}%")
                    ->orWhere('tipe_perangkat', 'like', "%{$search}%")
                    ->orWhere('sn_perangkat', 'like', "%{$search}%")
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
            ->orderByDesc('created_at')
            ->orderByDesc('id')
            ->paginate($perPage)
            ->withQueryString();

        $racks = GoodsOut::query()
            ->pluck('rack_perangkat')
            ->flatten()
            ->unique()
            ->filter()
            ->sort()
            ->values()
            ->all();

        $goodsInItems = GoodsIn::query()
            ->orderBy('nama_pelanggan')
            ->orderByDesc('tanggal_perangkat')
            ->get([
                'id',
                'nama_pelanggan',
                'vendor_perangkat',
                'jenis_perangkat',
                'tipe_perangkat',
                'sn_perangkat',
                'dc_perangkat',
                'rack_perangkat',
                'sfp_perangkat',
                'pc_perangkat',
                'owner_perangkat',
                'deskripsi_perangkat',
            ]);

        return Inertia::render('DataCenter/GoodsOuts', [
            'records' => $records,
            'goodsInItems' => $goodsInItems,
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
                'customers' => GoodsOut::query()->whereNotNull('nama_pelanggan')->distinct()->orderBy('nama_pelanggan')->pluck('nama_pelanggan')->values()->all(),
                'types' => GoodsOut::query()->whereNotNull('jenis_perangkat')->distinct()->orderBy('jenis_perangkat')->pluck('jenis_perangkat')->values()->all(),
                'racks' => $racks,
                'vendors' => GoodsOut::query()->whereNotNull('vendor_perangkat')->distinct()->orderBy('vendor_perangkat')->pluck('vendor_perangkat')->values()->all(),
            ],
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $this->validatePayload($request);
        GoodsOut::create($validated);

        return back()->with('success', 'Surat keluar barang (Goods Out) berhasil ditambahkan.');
    }

    public function update(Request $request, GoodsOut $goodsOut): RedirectResponse
    {
        $validated = $this->validatePayload($request);
        $goodsOut->update($validated);

        return back()->with('success', 'Data Goods Out berhasil diperbarui.');
    }

    public function destroy(GoodsOut $goodsOut): RedirectResponse
    {
        $goodsOut->delete();

        return back()->with('success', 'Data Goods Out berhasil dihapus.');
    }

    public function bulkDestroy(Request $request): RedirectResponse
    {
        $ids = $request->validate([
            'ids' => ['required', 'array', 'min:1'],
            'ids.*' => ['integer'],
        ])['ids'];

        GoodsOut::whereIn('id', $ids)->delete();

        return back()->with('success', count($ids) . ' data Goods Out berhasil dihapus.');
    }

    private function validatePayload(Request $request): array
    {
        return $request->validate([
            'nama_pelanggan' => ['required', 'string', 'max:255'],
            'vendor_perangkat' => ['required', 'string', 'max:255'],
            'jenis_perangkat' => ['required', 'in:Router,Switch,Server'],
            'tipe_perangkat' => ['required', 'string', 'max:255'],
            'sn_perangkat' => ['required', 'string', 'max:255'],
            'tanggal_perangkat' => ['required', 'date'],
            'dc_perangkat' => ['required', 'in:IDC-3D,Cyber APJII,Equinix'],
            'rack_perangkat' => ['required', 'array', 'min:1'],
            'rack_perangkat.*' => ['string', 'max:100'],
            'sfp_perangkat' => ['required', 'in:Pelanggan,GMDP'],
            'pc_perangkat' => ['required', 'in:Pelanggan,GMDP'],
            'owner_perangkat' => ['required', 'in:Pelanggan,GMDP'],
            'status_perangkat' => ['required', 'in:Pending,Disetujui,Selesai'],
            'deskripsi_perangkat' => ['nullable', 'string'],
        ]);
    }
}
