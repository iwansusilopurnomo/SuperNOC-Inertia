<?php

namespace App\Http\Controllers\RequestList;

use App\Http\Controllers\Controller;
use App\Models\OrderBarang;
use Carbon\Carbon;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class OrderBarangController extends Controller
{
    public function index(Request $request): Response
    {
        $search = trim((string) $request->input('search', ''));
        $status = (string) $request->input('status_approval', '');
        $departemen = (string) $request->input('departemen', '');
        $perPage = (int) $request->input('per_page', 10);
        if (! in_array($perPage, [10, 25, 50, 100], true)) {
            $perPage = 10;
        }

        $query = OrderBarang::query();

        if ($search !== '') {
            $query->where(function ($q) use ($search) {
                $q->where('nomor_surat', 'like', "%{$search}%")
                    ->orWhere('nama_pembuat', 'like', "%{$search}%")
                    ->orWhere('departemen', 'like', "%{$search}%")
                    ->orWhere('lokasi', 'like', "%{$search}%")
                    ->orWhere('catatan', 'like', "%{$search}%");
            });
        }

        if ($status !== '') {
            $query->where('status_approval', $status);
        }
        if ($departemen !== '') {
            $query->where('departemen', $departemen);
        }

        $records = $query
            ->orderByDesc('created_at')
            ->orderByDesc('id')
            ->paginate($perPage)
            ->withQueryString();

        $nextNomorSurat = sprintf(
            '%03d/PB-GMDP/%s/%d',
            (OrderBarang::max('id') ?? 0) + 1,
            Carbon::now()->format('m'),
            Carbon::now()->year
        );

        return Inertia::render('RequestList/OrderBarangs', [
            'records' => $records,
            'nextNomorSurat' => $nextNomorSurat,
            'filters' => [
                'search' => $search,
                'status_approval' => $status,
                'departemen' => $departemen,
                'per_page' => $perPage,
            ],
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $this->validateAndCompute($request);
        $record = OrderBarang::create($validated);

        $record->initializeApprovals();
        $record->sendApprovalWhatsAppNotifications();

        return back()->with('success', 'Permintaan barang berhasil disimpan dan notifikasi approval WA telah dikirim.');
    }

    public function update(Request $request, OrderBarang $orderBarang): RedirectResponse
    {
        $validated = $this->validateAndCompute($request);
        $orderBarang->update($validated);

        return back()->with('success', 'Data permintaan barang berhasil diperbarui.');
    }

    public function resendWa(OrderBarang $orderBarang): RedirectResponse
    {
        $orderBarang->sendApprovalWhatsAppNotifications();

        return back()->with('success', 'Notifikasi approval WhatsApp berhasil dikirim ulang ke PIC terkait.');
    }

    public function approveManual(OrderBarang $orderBarang): RedirectResponse
    {
        if (empty($orderBarang->approval_data) || ! is_array($orderBarang->approval_data)) {
            $orderBarang->initializeApprovals();
            $orderBarang->refresh();
        }

        $approvals = $orderBarang->approval_data ?? [];
        foreach ($approvals as &$appr) {
            $appr['status'] = 'approved';
            $appr['approved_at'] = now()->toDateTimeString();
            $appr['notes'] = 'Disetujui manual melalui Panel Admin';
        }
        unset($appr);

        $orderBarang->approval_data = $approvals;
        $orderBarang->status_approval = 'approved';
        $orderBarang->approved_at = now();
        $orderBarang->save();

        return back()->with('success', 'Pengajuan disetujui manual. Dokumen PDF resmi kini aktif.');
    }

    public function destroy(OrderBarang $orderBarang): RedirectResponse
    {
        $orderBarang->delete();

        return back()->with('success', 'Permintaan barang berhasil dihapus.');
    }

    public function bulkDestroy(Request $request): RedirectResponse
    {
        $ids = $request->validate([
            'ids' => ['required', 'array', 'min:1'],
            'ids.*' => ['integer'],
        ])['ids'];

        OrderBarang::whereIn('id', $ids)->delete();

        return back()->with('success', count($ids) . ' data permintaan barang berhasil dihapus.');
    }

    private function validateAndCompute(Request $request): array
    {
        $validated = $request->validate([
            'nomor_surat' => ['nullable', 'string', 'max:100'],
            'tanggal' => ['required', 'date'],
            'nama_pembuat' => ['required', 'string', 'max:255'],
            'departemen' => ['required', 'in:Teknisi,NOC,Admin'],
            'lokasi' => ['required', 'in:Tangerang,Kebumen,Karanganyar/Palur'],
            'catatan' => ['nullable', 'string', 'max:1000'],
            'tanda_tangan' => ['required', 'string'],
            'items' => ['required', 'array', 'min:1'],
            'items.*.nama_barang' => ['required', 'string', 'max:255'],
            'items.*.jumlah' => ['required', 'numeric', 'min:1'],
            'items.*.satuan' => ['required', 'string', 'max:50'],
            'items.*.harga_satuan' => ['required'],
            'items.*.keterangan' => ['nullable', 'string', 'max:500'],
        ]);

        $grandTotal = 0;
        $normalizedItems = [];

        foreach ($validated['items'] as $item) {
            $qty = (float) ($item['jumlah'] ?? 1);
            $price = (int) preg_replace('/\D/', '', (string) ($item['harga_satuan'] ?? '0'));
            $lineTotal = (int) round($qty * $price);
            $grandTotal += $lineTotal;

            $normalizedItems[] = [
                'nama_barang' => trim((string) $item['nama_barang']),
                'jumlah' => $qty,
                'satuan' => trim((string) ($item['satuan'] ?? 'pcs')),
                'harga_satuan' => $price,
                'total' => $lineTotal,
                'keterangan' => trim((string) ($item['keterangan'] ?? '')),
            ];
        }

        return [
            'nomor_surat' => $validated['nomor_surat'] ?: null,
            'tanggal' => $validated['tanggal'],
            'nama_pembuat' => $validated['nama_pembuat'],
            'departemen' => $validated['departemen'],
            'lokasi' => $validated['lokasi'],
            'catatan' => $validated['catatan'] ?? null,
            'tanda_tangan' => $validated['tanda_tangan'],
            'items' => $normalizedItems,
            'grand_total' => $grandTotal,
        ];
    }
}
