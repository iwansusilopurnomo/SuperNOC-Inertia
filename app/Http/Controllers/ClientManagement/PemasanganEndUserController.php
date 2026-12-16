<?php

namespace App\Http\Controllers\ClientManagement;

use App\Http\Controllers\Controller;
use App\Models\PemasanganEndUser;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class PemasanganEndUserController extends Controller
{
    public function index(Request $request): Response
    {
        $search = trim((string) $request->input('search', ''));
        $bulanan = (string) $request->input('bulanan_enduser', '');
        $perPage = min(100, max(10, (int) $request->input('per_page', 15)));

        $query = PemasanganEndUser::query();

        if ($search !== '') {
            $query->where(function ($q) use ($search) {
                $q->where('nama_enduser', 'like', "%{$search}%")
                    ->orWhere('alamat_enduser', 'like', "%{$search}%")
                    ->orWhere('telp_enduser', 'like', "%{$search}%");
            });
        }

        if ($bulanan !== '') {
            $query->where('bulanan_enduser', $bulanan);
        }

        $records = $query
            ->orderByDesc('id')
            ->paginate($perPage)
            ->withQueryString();

        $paketOptions = PemasanganEndUser::query()
            ->whereNotNull('bulanan_enduser')
            ->where('bulanan_enduser', '!=', '')
            ->distinct()
            ->pluck('bulanan_enduser')
            ->values()
            ->all();

        return Inertia::render('ClientManagement/PemasanganEndUsers', [
            'records' => $records,
            'paketOptions' => $paketOptions,
            'filters' => [
                'search' => $search,
                'bulanan_enduser' => $bulanan,
                'per_page' => $perPage,
            ],
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        PemasanganEndUser::create($this->validatePayload($request));
        return back()->with('success', 'Data pemasangan end user berhasil ditambahkan.');
    }

    public function update(Request $request, PemasanganEndUser $pemasanganEndUser): RedirectResponse
    {
        $pemasanganEndUser->update($this->validatePayload($request));
        return back()->with('success', 'Data pemasangan end user berhasil diperbarui.');
    }

    public function destroy(PemasanganEndUser $pemasanganEndUser): RedirectResponse
    {
        $pemasanganEndUser->delete();
        return back()->with('success', 'Data pemasangan end user berhasil dihapus.');
    }

    public function bulkDestroy(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'ids' => ['required', 'array', 'min:1'],
            'ids.*' => ['integer'],
        ]);

        $deleted = PemasanganEndUser::whereIn('id', $validated['ids'])->delete();
        return back()->with('success', "{$deleted} data pemasangan end user berhasil dihapus.");
    }

    private function validatePayload(Request $request): array
    {
        return $request->validate([
            'nama_enduser' => ['required', 'string', 'max:255'],
            'alamat_enduser' => ['nullable', 'string'],
            'telp_enduser' => ['nullable', 'string', 'max:100'],
            'request_enduser' => ['nullable', 'date'],
            'active_enduser' => ['nullable', 'date'],
            'bulanan_enduser' => ['nullable', 'string', 'max:100'],
            'pemasangan_enduser' => ['nullable', 'string', 'max:100'],
        ]);
    }
}
