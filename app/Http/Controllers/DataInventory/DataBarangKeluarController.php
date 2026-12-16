<?php

namespace App\Http\Controllers\DataInventory;

use App\Http\Controllers\Controller;
use App\Models\DataBarangKeluar;
use App\Models\DataInventory;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;

class DataBarangKeluarController extends Controller
{
    public function index(Request $request): Response
    {
        $search = trim((string) $request->input('search', ''));
        $inventoryId = (string) $request->input('data_inventory_id', '');
        $perPage = (int) $request->input('per_page', 10);
        if (! in_array($perPage, [10, 25, 50, 100], true)) {
            $perPage = 10;
        }

        $query = DataBarangKeluar::query()->with('inventory:id,nama_perangkat,kategori_perangkat,vendor_perangkat,tipe_perangkat,sn_perangkat,jumlah_perangkat,lokasi_perangkat');

        if ($search !== '') {
            $query->where(function ($q) use ($search) {
                $q->where('lokasi_keluar', 'like', "%{$search}%")
                    ->orWhere('keterangan_keluar', 'like', "%{$search}%")
                    ->orWhere('jumlah_keluar', 'like', "%{$search}%")
                    ->orWhereHas('inventory', fn ($sub) => $sub->where('nama_perangkat', 'like', "%{$search}%"));
            });
        }

        if ($inventoryId !== '') {
            $query->where('data_inventory_id', $inventoryId);
        }

        $records = $query
            ->orderByDesc('tanggal_keluar')
            ->orderByDesc('id')
            ->paginate($perPage)
            ->withQueryString();

        $inventories = DataInventory::query()
            ->orderBy('nama_perangkat')
            ->get(['id', 'nama_perangkat', 'kategori_perangkat', 'jumlah_perangkat', 'lokasi_perangkat']);

        return Inertia::render('DataInventory/DataBarangKeluars', [
            'records' => $records,
            'inventories' => $inventories,
            'filters' => [
                'search' => $search,
                'data_inventory_id' => $inventoryId,
                'per_page' => $perPage,
            ],
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'data_inventory_id' => ['required', 'integer', 'exists:data_inventories,id'],
            'jumlah_keluar' => ['required', 'integer', 'min:1'],
            'tanggal_keluar' => ['required', 'date'],
            'lokasi_keluar' => ['nullable', 'string', 'max:255'],
            'keterangan_keluar' => ['nullable', 'string', 'max:1000'],
            'foto_keluar_file' => ['nullable', 'image', 'max:10240'],
        ]);

        $inventory = DataInventory::findOrFail($validated['data_inventory_id']);
        $stok = (int) ($inventory->jumlah_perangkat ?? 0);

        if ((int) $validated['jumlah_keluar'] > $stok) {
            throw ValidationException::withMessages([
                'jumlah_keluar' => "Stok tidak mencukupi. Sisa stok saat ini: {$stok}",
            ]);
        }

        $fotoPath = null;
        if ($request->hasFile('foto_keluar_file') && $request->file('foto_keluar_file')->isValid()) {
            $fotoPath = $request->file('foto_keluar_file')->store('barang-keluar/surat', 'public');
        }

        DataBarangKeluar::create([
            'data_inventory_id' => $validated['data_inventory_id'],
            'jumlah_keluar' => $validated['jumlah_keluar'],
            'tanggal_keluar' => $validated['tanggal_keluar'],
            'lokasi_keluar' => $validated['lokasi_keluar'] ?? null,
            'keterangan_keluar' => $validated['keterangan_keluar'] ?? null,
            'foto_keluar' => $fotoPath,
        ]);

        $this->clearInventoryCaches();

        return back()->with('success', 'Data barang keluar berhasil dicatat dan stok diperbarui.');
    }

    public function update(Request $request, DataBarangKeluar $dataBarangKeluar): RedirectResponse
    {
        $validated = $request->validate([
            'data_inventory_id' => ['required', 'integer', 'exists:data_inventories,id'],
            'jumlah_keluar' => ['required', 'integer', 'min:1'],
            'tanggal_keluar' => ['required', 'date'],
            'lokasi_keluar' => ['nullable', 'string', 'max:255'],
            'keterangan_keluar' => ['nullable', 'string', 'max:1000'],
            'foto_keluar_file' => ['nullable', 'image', 'max:10240'],
            'remove_foto' => ['nullable', 'boolean'],
        ]);

        $oldInventoryId = (int) $dataBarangKeluar->data_inventory_id;
        $newInventoryId = (int) $validated['data_inventory_id'];
        $oldQty = (int) $dataBarangKeluar->jumlah_keluar;
        $newQty = (int) $validated['jumlah_keluar'];

        $targetInventory = DataInventory::findOrFail($newInventoryId);
        $availableStock = (int) ($targetInventory->jumlah_perangkat ?? 0) + ($oldInventoryId === $newInventoryId ? $oldQty : 0);

        if ($newQty > $availableStock) {
            throw ValidationException::withMessages([
                'jumlah_keluar' => "Stok tidak mencukupi. Sisa stok tersedia: {$availableStock}",
            ]);
        }

        $fotoPath = $dataBarangKeluar->foto_keluar;
        if ($request->boolean('remove_foto') && $fotoPath) {
            if (Storage::disk('public')->exists($fotoPath)) {
                Storage::disk('public')->delete($fotoPath);
            }
            $fotoPath = null;
        }
        if ($request->hasFile('foto_keluar_file') && $request->file('foto_keluar_file')->isValid()) {
            if ($fotoPath && Storage::disk('public')->exists($fotoPath)) {
                Storage::disk('public')->delete($fotoPath);
            }
            $fotoPath = $request->file('foto_keluar_file')->store('barang-keluar/surat', 'public');
        }

        DB::transaction(function () use ($dataBarangKeluar, $validated, $oldInventoryId, $newInventoryId, $oldQty, $newQty, $fotoPath) {
            if ($oldInventoryId === $newInventoryId) {
                $diff = $newQty - $oldQty;
                if ($diff > 0) {
                    DataInventory::where('id', $newInventoryId)->decrement('jumlah_perangkat', $diff);
                } elseif ($diff < 0) {
                    DataInventory::where('id', $newInventoryId)->increment('jumlah_perangkat', abs($diff));
                }
            } else {
                DataInventory::where('id', $oldInventoryId)->increment('jumlah_perangkat', $oldQty);
                DataInventory::where('id', $newInventoryId)->decrement('jumlah_perangkat', $newQty);
            }

            $dataBarangKeluar->update([
                'data_inventory_id' => $newInventoryId,
                'jumlah_keluar' => $newQty,
                'tanggal_keluar' => $validated['tanggal_keluar'],
                'lokasi_keluar' => $validated['lokasi_keluar'] ?? null,
                'keterangan_keluar' => $validated['keterangan_keluar'] ?? null,
                'foto_keluar' => $fotoPath,
            ]);
        });

        $this->clearInventoryCaches();

        return back()->with('success', 'Data barang keluar berhasil diperbarui.');
    }

    public function destroy(DataBarangKeluar $dataBarangKeluar): RedirectResponse
    {
        if ($dataBarangKeluar->foto_keluar && Storage::disk('public')->exists($dataBarangKeluar->foto_keluar)) {
            Storage::disk('public')->delete($dataBarangKeluar->foto_keluar);
        }
        $dataBarangKeluar->delete();
        $this->clearInventoryCaches();

        return back()->with('success', 'Data barang keluar dihapus dan stok dikembalikan.');
    }

    public function bulkDestroy(Request $request): RedirectResponse
    {
        $ids = $request->validate([
            'ids' => ['required', 'array', 'min:1'],
            'ids.*' => ['integer'],
        ])['ids'];

        // Delete individually so booted() restores inventory stock accurately
        DataBarangKeluar::whereIn('id', $ids)->get()->each(function (DataBarangKeluar $item) {
            if ($item->foto_keluar && Storage::disk('public')->exists($item->foto_keluar)) {
                Storage::disk('public')->delete($item->foto_keluar);
            }
            $item->delete();
        });

        $this->clearInventoryCaches();

        return back()->with('success', count($ids) . ' data barang keluar dihapus dan stok dikembalikan.');
    }

    private function clearInventoryCaches(): void
    {
        Cache::forget('inventory_stats_overview');
        Cache::forget('dashboard:inventory_overview');
    }
}
