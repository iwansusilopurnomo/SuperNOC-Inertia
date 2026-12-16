<?php

namespace App\Http\Controllers\RequestList;

use App\Http\Controllers\Controller;
use App\Models\DaftarVendor;
use App\Models\PurchaseOrder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Inertia\Inertia;
use Inertia\Response;

class PurchaseOrderController extends Controller
{
    public function index(Request $request): Response
    {
        $search = trim((string) $request->input('search', ''));
        $namaPelanggan = (string) $request->input('nama_pelanggan', '');
        $namaVendor = (string) $request->input('nama_vendor', '');
        $statusPo = (string) $request->input('status_po', '');
        $perPage = (int) $request->input('per_page', 10);
        if (! in_array($perPage, [10, 25, 50, 200], true)) {
            $perPage = 10;
        }

        $query = PurchaseOrder::query();

        if ($search !== '') {
            $query->where(function ($q) use ($search) {
                $q->where('nama_pelanggan', 'like', "%{$search}%")
                    ->orWhere('nama_vendor', 'like', "%{$search}%")
                    ->orWhere('alamat_lastmile', 'like', "%{$search}%")
                    ->orWhere('jenis_po', 'like', "%{$search}%")
                    ->orWhere('kapasitas_po', 'like', "%{$search}%")
                    ->orWhere('keterangan', 'like', "%{$search}%");
            });
        }

        if ($namaPelanggan !== '') {
            $query->where('nama_pelanggan', $namaPelanggan);
        }
        if ($namaVendor !== '') {
            $query->where('nama_vendor', $namaVendor);
        }
        if ($statusPo !== '') {
            $query->where('status_po', $statusPo);
        }

        $records = $query
            ->orderByDesc('created_at')
            ->orderByDesc('id')
            ->paginate($perPage)
            ->withQueryString();

        $vendors = DaftarVendor::query()
            ->orderBy('nama_vendor')
            ->get(['id', 'nama_vendor', 'alamat_vendor', 'payment_vendor', 'otc_vendor']);

        return Inertia::render('RequestList/PurchaseOrders', [
            'records' => $records,
            'vendors' => $vendors,
            'filters' => [
                'search' => $search,
                'nama_pelanggan' => $namaPelanggan,
                'nama_vendor' => $namaVendor,
                'status_po' => $statusPo,
                'per_page' => $perPage,
            ],
            'filterOptions' => [
                'customers' => PurchaseOrder::query()->whereNotNull('nama_pelanggan')->distinct()->orderBy('nama_pelanggan')->pluck('nama_pelanggan')->values()->all(),
                'vendors' => PurchaseOrder::query()->whereNotNull('nama_vendor')->distinct()->orderBy('nama_vendor')->pluck('nama_vendor')->values()->all(),
            ],
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $this->validatePayload($request, true);

        $kesanggupanPath = null;
        if ($request->hasFile('upload_kesanggupan_file') && $request->file('upload_kesanggupan_file')->isValid()) {
            $file = $request->file('upload_kesanggupan_file');
            $filename = time() . '_' . preg_replace('/[^A-Za-z0-9._-]/', '_', $file->getClientOriginalName());
            $kesanggupanPath = $file->storeAs('purchase-orders/kesanggupan', $filename, 'public');
        }

        $validated['upload_kesanggupan'] = $kesanggupanPath ? [$kesanggupanPath] : [];
        unset($validated['upload_kesanggupan_file']);

        PurchaseOrder::create($validated);

        return back()->with('success', 'Purchase Order berhasil ditambahkan.');
    }

    public function update(Request $request, PurchaseOrder $purchaseOrder): RedirectResponse
    {
        $validated = $this->validatePayload($request, false);

        $current = $purchaseOrder->upload_kesanggupan;
        if ($request->hasFile('upload_kesanggupan_file') && $request->file('upload_kesanggupan_file')->isValid()) {
            $file = $request->file('upload_kesanggupan_file');
            $filename = time() . '_' . preg_replace('/[^A-Za-z0-9._-]/', '_', $file->getClientOriginalName());
            $newPath = $file->storeAs('purchase-orders/kesanggupan', $filename, 'public');
            $validated['upload_kesanggupan'] = [$newPath];
        } else {
            $validated['upload_kesanggupan'] = $current;
        }
        unset($validated['upload_kesanggupan_file']);

        $purchaseOrder->update($validated);

        return back()->with('success', 'Purchase Order berhasil diperbarui.');
    }

    public function destroy(PurchaseOrder $purchaseOrder): RedirectResponse
    {
        foreach ((array) ($purchaseOrder->upload_kesanggupan ?? []) as $path) {
            if (is_string($path) && Storage::disk('public')->exists($path)) {
                Storage::disk('public')->delete($path);
            }
        }
        $purchaseOrder->delete();

        return back()->with('success', 'Purchase Order berhasil dihapus.');
    }

    public function bulkDestroy(Request $request): RedirectResponse
    {
        $ids = $request->validate([
            'ids' => ['required', 'array', 'min:1'],
            'ids.*' => ['integer'],
        ])['ids'];

        PurchaseOrder::whereIn('id', $ids)->delete();

        return back()->with('success', count($ids) . ' Purchase Order berhasil dihapus.');
    }

    private function validatePayload(Request $request, bool $isCreate): array
    {
        $jenis = (string) $request->input('jenis_po', '');
        $needsPrev = in_array($jenis, ['PO Upgrade', 'PO Downgrade', 'Upgrade', 'Downgrade'], true);

        $data = $request->validate([
            'nama_pelanggan' => ['required', 'string', 'max:255'],
            'nama_vendor' => ['required', 'string', 'max:255'],
            'alamat_vendor' => ['required', 'string', 'max:1000'],
            'jenis_po' => ['required', 'in:PO Layanan Baru,PO Upgrade,PO Downgrade'],
            'alamat_lastmile' => ['required', 'string', 'max:1000'],
            'kapasitas_sebelumnya' => [$needsPrev ? 'required' : 'nullable', 'string', 'max:100'],
            'kapasitas_po' => ['nullable', 'string', 'max:100'],
            'payment_vendor' => ['nullable', 'string', 'max:255'],
            'rfs_po' => ['nullable', 'string', 'max:50'],
            'kontrak_po' => ['required', 'string', 'max:100'],
            'monthly_po' => ['required', 'string', 'max:100'],
            'otc_vendor' => ['required', 'string', 'max:100'],
            'status_po' => ['nullable', 'in:Sent,Pending,Rejected,Completed,Canceled'],
            'upload_kesanggupan_file' => [$isCreate ? 'required' : 'nullable', 'file', 'max:10240'],
            'keterangan' => ['nullable', 'string', 'max:1000'],
        ]);

        if (! $needsPrev) {
            $data['kapasitas_sebelumnya'] = null;
        }
        $data['rfs_po'] = trim((string) ($data['rfs_po'] ?? '')) ?: 'ASAP';
        $data['monthly_po'] = preg_replace('/\D/', '', (string) $data['monthly_po']);
        $data['otc_vendor'] = preg_replace('/\D/', '', (string) $data['otc_vendor']);

        return $data;
    }
}
