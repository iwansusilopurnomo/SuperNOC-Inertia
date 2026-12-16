<?php

namespace App\Http\Controllers\DataInventory;

use App\Http\Controllers\Controller;
use App\Models\DataInventory;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Inertia\Inertia;
use Inertia\Response;

class DataInventoryController extends Controller
{
    public function index(Request $request): Response
    {
        $search = trim((string) $request->input('search', ''));
        $kategori = (string) $request->input('kategori_perangkat', '');
        $status = (string) $request->input('status_perangkat', '');
        $perPage = (int) $request->input('per_page', 10);
        if (! in_array($perPage, [10, 25, 50, 100], true)) {
            $perPage = 10;
        }

        $query = DataInventory::query();

        if ($search !== '') {
            $query->where(function ($q) use ($search) {
                $q->where('nama_perangkat', 'like', "%{$search}%")
                    ->orWhere('kategori_perangkat', 'like', "%{$search}%")
                    ->orWhere('vendor_perangkat', 'like', "%{$search}%")
                    ->orWhere('tipe_perangkat', 'like', "%{$search}%")
                    ->orWhere('sn_perangkat', 'like', "%{$search}%")
                    ->orWhere('lokasi_perangkat', 'like', "%{$search}%")
                    ->orWhere('status_perangkat', 'like', "%{$search}%")
                    ->orWhere('keterangan_perangkat', 'like', "%{$search}%");
            });
        }

        if ($kategori !== '') {
            $query->where('kategori_perangkat', $kategori);
        }
        if ($status !== '') {
            $query->where('status_perangkat', $status);
        }

        $records = $query
            ->orderByDesc('tanggal_perangkat')
            ->orderByDesc('id')
            ->paginate($perPage)
            ->withQueryString();

        return Inertia::render('DataInventory/DataInventories', [
            'records' => $records,
            'filters' => [
                'search' => $search,
                'kategori_perangkat' => $kategori,
                'status_perangkat' => $status,
                'per_page' => $perPage,
            ],
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $this->validatePayload($request);
        DataInventory::create($validated);
        $this->clearInventoryCaches();

        return back()->with('success', 'Data barang masuk berhasil ditambahkan.');
    }

    public function update(Request $request, DataInventory $dataInventory): RedirectResponse
    {
        $validated = $this->validatePayload($request);
        $dataInventory->update($validated);
        $this->clearInventoryCaches();

        return back()->with('success', 'Data barang masuk berhasil diperbarui.');
    }

    public function destroy(DataInventory $dataInventory): RedirectResponse
    {
        $dataInventory->delete();
        $this->clearInventoryCaches();

        return back()->with('success', 'Data barang masuk berhasil dihapus.');
    }

    public function bulkDestroy(Request $request): RedirectResponse
    {
        $ids = $request->validate([
            'ids' => ['required', 'array', 'min:1'],
            'ids.*' => ['integer'],
        ])['ids'];

        DataInventory::whereIn('id', $ids)->delete();
        $this->clearInventoryCaches();

        return back()->with('success', count($ids) . ' data barang masuk berhasil dihapus.');
    }

    private function validatePayload(Request $request): array
    {
        return $request->validate([
            'nama_perangkat' => ['required', 'string', 'max:255'],
            'kategori_perangkat' => ['nullable', 'in:Router,Switch,Server,SFP1G,SFP10G,QSFP40G,QSFP100G-CWDM4,QSFP100G-LR4,Kabel Patch Core'],
            'vendor_perangkat' => ['nullable', 'string', 'max:255'],
            'tipe_perangkat' => ['nullable', 'string', 'max:255'],
            'sn_perangkat' => ['nullable', 'string', 'max:255'],
            'jumlah_perangkat' => ['nullable', 'integer', 'min:0'],
            'lokasi_perangkat' => ['nullable', 'string', 'max:255'],
            'status_perangkat' => ['nullable', 'in:Aktif,Backup,Rusak,Idle'],
            'tanggal_perangkat' => ['required', 'date'],
            'keterangan_perangkat' => ['nullable', 'string', 'max:1000'],
        ]);
    }

    private function clearInventoryCaches(): void
    {
        Cache::forget('inventory_stats_overview');
        Cache::forget('dashboard:inventory_overview');
    }
}
