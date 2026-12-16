<?php

namespace App\Http\Controllers\ClientManagement;

use App\Http\Controllers\Controller;
use App\Models\DaftarVendor;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class DaftarVendorController extends Controller
{
    public function index(Request $request): Response
    {
        $search = trim((string) $request->input('search', ''));
        $perPage = min(100, max(10, (int) $request->input('per_page', 15)));

        $query = DaftarVendor::query();

        if ($search !== '') {
            $query->where(function ($q) use ($search) {
                $q->where('nama_vendor', 'like', "%{$search}%")
                    ->orWhere('alamat_vendor', 'like', "%{$search}%")
                    ->orWhere('nama_sales', 'like', "%{$search}%")
                    ->orWhere('telp_sales', 'like', "%{$search}%")
                    ->orWhere('acc_vendor', 'like', "%{$search}%");
            });
        }

        $records = $query
            ->orderByDesc('id')
            ->paginate($perPage)
            ->withQueryString();

        return Inertia::render('ClientManagement/DaftarVendors', [
            'records' => $records,
            'filters' => [
                'search' => $search,
                'per_page' => $perPage,
            ],
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        DaftarVendor::create($this->validatePayload($request));
        return back()->with('success', 'Data vendor berhasil ditambahkan.');
    }

    public function update(Request $request, DaftarVendor $daftarVendor): RedirectResponse
    {
        $daftarVendor->update($this->validatePayload($request));
        return back()->with('success', 'Data vendor berhasil diperbarui.');
    }

    public function destroy(DaftarVendor $daftarVendor): RedirectResponse
    {
        $daftarVendor->delete();
        return back()->with('success', 'Data vendor berhasil dihapus.');
    }

    public function bulkDestroy(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'ids' => ['required', 'array', 'min:1'],
            'ids.*' => ['integer'],
        ]);

        $deleted = DaftarVendor::whereIn('id', $validated['ids'])->delete();
        return back()->with('success', "{$deleted} data vendor berhasil dihapus.");
    }

    private function validatePayload(Request $request): array
    {
        $validated = $request->validate([
            'nama_vendor' => ['required', 'string', 'max:255'],
            'alamat_vendor' => ['required', 'string'],
            'nama_sales' => ['required', 'string', 'max:255'],
            'telp_sales' => ['nullable', 'string', 'max:100'],
            'acc_vendor' => ['required', 'string', 'max:255'],
            'otc_vendor' => ['required', 'string', 'max:255'],
            'payment_vendor' => ['required', 'string', 'max:255'],
        ]);

        $validated['otc_vendor'] = preg_replace('/\D/', '', (string) $validated['otc_vendor']);
        return $validated;
    }
}
