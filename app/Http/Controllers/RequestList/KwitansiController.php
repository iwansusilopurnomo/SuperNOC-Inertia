<?php

namespace App\Http\Controllers\RequestList;

use App\Helpers\TerbilangHelper;
use App\Http\Controllers\Controller;
use App\Models\Kwitansi;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class KwitansiController extends Controller
{
    public function index(Request $request): Response
    {
        $search = trim((string) $request->input('search', ''));
        $picHandle = (string) $request->input('pic_handle', '');
        $perPage = (int) $request->input('per_page', 10);
        if (! in_array($perPage, [10, 25, 50, 100], true)) {
            $perPage = 10;
        }

        $query = Kwitansi::query();

        if ($search !== '') {
            $query->where(function ($q) use ($search) {
                $q->where('nomor_kwitansi', 'like', "%{$search}%")
                    ->orWhere('telah_terima_dari', 'like', "%{$search}%")
                    ->orWhere('untuk_pembayaran', 'like', "%{$search}%")
                    ->orWhere('pic_handle', 'like', "%{$search}%");
            });
        }

        if ($picHandle !== '') {
            $query->where('pic_handle', $picHandle);
        }

        $records = $query
            ->orderByDesc('created_at')
            ->orderByDesc('id')
            ->paginate($perPage)
            ->withQueryString();

        $records->getCollection()->transform(function (Kwitansi $item) {
            $arr = $item->toArray();
            $arr['display_nomor'] = $item->display_nomor;
            $arr['terbilang'] = $item->terbilang;
            return $arr;
        });

        return Inertia::render('RequestList/Kwitansis', [
            'records' => $records,
            'nextNomor' => Kwitansi::generateNextNomor(),
            'filters' => [
                'search' => $search,
                'pic_handle' => $picHandle,
                'per_page' => $perPage,
            ],
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $this->validatePayload($request);
        if (empty($validated['terbilang'])) {
            $validated['terbilang'] = TerbilangHelper::make($validated['nominal_uang']);
        }

        Kwitansi::create($validated);

        return back()->with('success', 'Kwitansi berhasil dibuat.');
    }

    public function update(Request $request, Kwitansi $kwitansi): RedirectResponse
    {
        $validated = $this->validatePayload($request);
        if (empty($validated['terbilang'])) {
            $validated['terbilang'] = TerbilangHelper::make($validated['nominal_uang']);
        }

        $kwitansi->update($validated);

        return back()->with('success', 'Kwitansi berhasil diperbarui.');
    }

    public function destroy(Kwitansi $kwitansi): RedirectResponse
    {
        $kwitansi->delete();

        return back()->with('success', 'Kwitansi berhasil dihapus.');
    }

    public function bulkDestroy(Request $request): RedirectResponse
    {
        $ids = $request->validate([
            'ids' => ['required', 'array', 'min:1'],
            'ids.*' => ['integer'],
        ])['ids'];

        Kwitansi::whereIn('id', $ids)->delete();

        return back()->with('success', count($ids) . ' kwitansi berhasil dihapus.');
    }

    private function validatePayload(Request $request): array
    {
        return $request->validate([
            'nomor_kwitansi' => ['nullable', 'string', 'max:100'],
            'telah_terima_dari' => ['required', 'string', 'max:255'],
            'nominal_uang' => ['required', 'numeric', 'min:0'],
            'terbilang' => ['nullable', 'string', 'max:1000'],
            'untuk_pembayaran' => ['required', 'string', 'max:1000'],
            'tanggal' => ['required', 'date'],
            'tempat' => ['required', 'string', 'max:100'],
            'pic_handle' => ['required', 'in:Mutiara Zahwa,Lia Lestari,Yohana'],
            'penandatangan' => ['nullable', 'string', 'max:100'],
        ]);
    }
}
