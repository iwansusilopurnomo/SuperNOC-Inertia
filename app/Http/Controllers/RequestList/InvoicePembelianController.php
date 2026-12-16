<?php

namespace App\Http\Controllers\RequestList;

use App\Http\Controllers\Controller;
use App\Models\InvoicePembelian;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class InvoicePembelianController extends Controller
{
    public function index(Request $request): Response
    {
        $search = trim((string) $request->input('search', ''));
        $status = (string) $request->input('status_pembayaran', '');
        $perPage = (int) $request->input('per_page', 10);
        if (! in_array($perPage, [10, 25, 50, 200], true)) {
            $perPage = 10;
        }

        $query = InvoicePembelian::query();

        if ($search !== '') {
            $query->where(function ($q) use ($search) {
                $q->where('nama_pelanggan', 'like', "%{$search}%")
                    ->orWhere('alamat_pelanggan', 'like', "%{$search}%")
                    ->orWhere('npwp_pelanggan', 'like', "%{$search}%")
                    ->orWhere('keterangan_pembelian', 'like', "%{$search}%");
            });
        }

        if ($status !== '') {
            $query->where('status_pembayaran', $status);
        }

        $records = $query
            ->orderByDesc('created_at')
            ->orderByDesc('id')
            ->paginate($perPage)
            ->withQueryString();

        return Inertia::render('RequestList/InvoicePembelians', [
            'records' => $records,
            'filters' => [
                'search' => $search,
                'status_pembayaran' => $status,
                'per_page' => $perPage,
            ],
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $this->validateAndCompute($request);
        InvoicePembelian::create($validated);

        return back()->with('success', 'Invoice berhasil dibuat.');
    }

    public function update(Request $request, InvoicePembelian $invoicePembelian): RedirectResponse
    {
        $validated = $this->validateAndCompute($request);
        $invoicePembelian->update($validated);

        return back()->with('success', 'Invoice berhasil diperbarui.');
    }

    public function destroy(InvoicePembelian $invoicePembelian): RedirectResponse
    {
        $invoicePembelian->delete();

        return back()->with('success', 'Invoice berhasil dihapus.');
    }

    public function bulkDestroy(Request $request): RedirectResponse
    {
        $ids = $request->validate([
            'ids' => ['required', 'array', 'min:1'],
            'ids.*' => ['integer'],
        ])['ids'];

        InvoicePembelian::whereIn('id', $ids)->delete();

        return back()->with('success', count($ids) . ' invoice berhasil dihapus.');
    }

    private function validateAndCompute(Request $request): array
    {
        $validated = $request->validate([
            'nama_pelanggan' => ['required', 'string', 'max:255'],
            'alamat_pelanggan' => ['required', 'string', 'max:500'],
            'npwp_pelanggan' => ['nullable', 'string', 'max:50'],
            'keterangan_pembelian' => ['nullable', 'string', 'max:500'],
            'tanggal_pembelian' => ['required', 'date'],
            'tempo_pembelian' => ['required', 'date'],
            'status_pembayaran' => ['required', 'in:UNPAID,PAID'],
            'pakai_ppn' => ['required', 'in:0,1'],
            'items' => ['required', 'array', 'min:1'],
            'items.*.item_pembelian' => ['required', 'string', 'max:255'],
            'items.*.unit_pembelian' => ['nullable', 'string', 'max:50'],
            'items.*.jumlah_pembelian' => ['required', 'numeric', 'min:0'],
            'items.*.satuan_pembelian' => ['required'],
        ]);

        $subtotal = 0;
        $normalizedItems = [];

        foreach ($validated['items'] as $item) {
            $qty = (float) ($item['jumlah_pembelian'] ?? 0);
            $satuan = (int) preg_replace('/\D/', '', (string) ($item['satuan_pembelian'] ?? '0'));
            $lineTotal = (int) round($qty * $satuan);
            $subtotal += $lineTotal;

            $normalizedItems[] = [
                'item_pembelian' => trim((string) $item['item_pembelian']),
                'unit_pembelian' => trim((string) ($item['unit_pembelian'] ?? '')),
                'jumlah_pembelian' => $qty,
                'satuan_pembelian' => $satuan,
                'harga_pembelian' => $lineTotal,
            ];
        }

        $ppn = $validated['pakai_ppn'] === '1' ? (int) round($subtotal * 0.11) : 0;
        $grandTotal = $subtotal + $ppn;

        return [
            'nama_pelanggan' => $validated['nama_pelanggan'],
            'alamat_pelanggan' => $validated['alamat_pelanggan'],
            'npwp_pelanggan' => $validated['npwp_pelanggan'] ?? null,
            'keterangan_pembelian' => $validated['keterangan_pembelian'] ?? null,
            'tanggal_pembelian' => $validated['tanggal_pembelian'],
            'tempo_pembelian' => $validated['tempo_pembelian'],
            'status_pembayaran' => $validated['status_pembayaran'],
            'pakai_ppn' => $validated['pakai_ppn'],
            'items' => $normalizedItems,
            'total_pembelian' => $subtotal,
            'ppn_pembelian' => $ppn,
            'harga_pembelian' => $grandTotal,
        ];
    }
}
