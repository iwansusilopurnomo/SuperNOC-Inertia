<?php

namespace App\Http\Controllers\RequestList;

use App\Http\Controllers\Controller;
use App\Models\PerubahanDataPelanggan;
use App\Models\Reseller;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Storage;
use Inertia\Inertia;
use Inertia\Response;

class PerubahanDataPelangganController extends Controller
{
    public function index(Request $request): Response
    {
        $search = trim((string) $request->input('search', ''));
        $status = (string) $request->input('status', '');
        $namaPelanggan = (string) $request->input('nama_pelanggan_lama', '');
        $perPage = (int) $request->input('per_page', 10);
        if (! in_array($perPage, [10, 25, 50, 100], true)) {
            $perPage = 10;
        }

        $query = PerubahanDataPelanggan::query();

        if ($search !== '') {
            $query->where(function ($q) use ($search) {
                $q->where('nama_pelanggan_lama', 'like', "%{$search}%")
                    ->orWhere('nama_pelanggan_baru', 'like', "%{$search}%")
                    ->orWhere('id_pelanggan_lama', 'like', "%{$search}%")
                    ->orWhere('nomor_form', 'like', "%{$search}%")
                    ->orWhere('catatan_lain', 'like', "%{$search}%");
            });
        }

        if ($status !== '') {
            $query->where('status', $status);
        }
        if ($namaPelanggan !== '') {
            $query->where('nama_pelanggan_lama', $namaPelanggan);
        }

        $records = $query
            ->orderByDesc('created_at')
            ->orderByDesc('id')
            ->paginate($perPage)
            ->withQueryString();

        return Inertia::render('RequestList/PerubahanDataPelanggans', [
            'records' => $records,
            'filters' => [
                'search' => $search,
                'status' => $status,
                'nama_pelanggan_lama' => $namaPelanggan,
                'per_page' => $perPage,
            ],
            'filterOptions' => [
                'customers' => PerubahanDataPelanggan::query()
                    ->whereNotNull('nama_pelanggan_lama')
                    ->distinct()
                    ->orderBy('nama_pelanggan_lama')
                    ->pluck('nama_pelanggan_lama')
                    ->values()
                    ->all(),
            ],
        ]);
    }

    public function lookupResellers(Request $request): JsonResponse
    {
        $q = trim((string) $request->input('q', ''));
        $query = Reseller::query();

        if ($q !== '') {
            $query->where(function ($sub) use ($q) {
                $sub->where('name', 'like', "%{$q}%")
                    ->orWhere('full_name', 'like', "%{$q}%")
                    ->orWhere('code', 'like', "%{$q}%");
            });
        }

        $items = $query
            ->orderBy('name')
            ->limit(25)
            ->get(['external_id', 'code', 'name', 'full_name', 'address', 'owner_name', 'phone', 'npwp']);

        return response()->json($items);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $this->extractAndValidate($request);
        $data['created_by'] = Auth::id();

        $attachmentPaths = [];
        if ($request->hasFile('attachment_files')) {
            foreach ($request->file('attachment_files') as $file) {
                if ($file && $file->isValid()) {
                    $attachmentPaths[] = $file->store('perubahan-data-pelanggan', 'public');
                }
            }
        }
        $data['attachments'] = $attachmentPaths;

        PerubahanDataPelanggan::create($data);

        return back()->with('success', 'Form Perubahan Data Pelanggan (FPDP) berhasil dibuat.');
    }

    public function update(Request $request, PerubahanDataPelanggan $perubahanDataPelanggan): RedirectResponse
    {
        $data = $this->extractAndValidate($request);

        $kept = is_array($request->input('existing_attachments'))
            ? array_values(array_filter($request->input('existing_attachments')))
            : (is_array($perubahanDataPelanggan->attachments) ? $perubahanDataPelanggan->attachments : []);

        $old = is_array($perubahanDataPelanggan->attachments) ? $perubahanDataPelanggan->attachments : [];
        foreach (array_diff($old, $kept) as $removed) {
            if (is_string($removed) && Storage::disk('public')->exists($removed)) {
                Storage::disk('public')->delete($removed);
            }
        }

        if ($request->hasFile('attachment_files')) {
            foreach ($request->file('attachment_files') as $file) {
                if ($file && $file->isValid()) {
                    $kept[] = $file->store('perubahan-data-pelanggan', 'public');
                }
            }
        }
        $data['attachments'] = $kept;

        $perubahanDataPelanggan->update($data);

        return back()->with('success', 'Form Perubahan Data Pelanggan berhasil diperbarui.');
    }

    public function destroy(PerubahanDataPelanggan $perubahanDataPelanggan): RedirectResponse
    {
        foreach ((array) ($perubahanDataPelanggan->attachments ?? []) as $path) {
            if (is_string($path) && Storage::disk('public')->exists($path)) {
                Storage::disk('public')->delete($path);
            }
        }
        $perubahanDataPelanggan->delete();

        return back()->with('success', 'Data Perubahan Pelanggan berhasil dihapus.');
    }

    public function bulkDestroy(Request $request): RedirectResponse
    {
        $ids = $request->validate([
            'ids' => ['required', 'array', 'min:1'],
            'ids.*' => ['integer'],
        ])['ids'];

        PerubahanDataPelanggan::whereIn('id', $ids)->delete();

        return back()->with('success', count($ids) . ' data Perubahan Pelanggan berhasil dihapus.');
    }

    private function extractAndValidate(Request $request): array
    {
        $validated = $request->validate([
            'id_pelanggan_lama' => ['nullable', 'string', 'max:100'],
            'nama_pelanggan_lama' => ['required', 'string', 'max:255'],
            'npwp_lama' => ['nullable', 'string', 'max:100'],
            'alamat_pelanggan_lama' => ['nullable', 'string'],
            'alamat_instalasi_lama' => ['nullable', 'string'],
            'pic_lama' => ['nullable', 'string', 'max:255'],
            'jabatan_lama' => ['required', 'string', 'max:255'],
            'telp_kantor_lama' => ['nullable', 'string', 'max:100'],
            'ext_lama' => ['nullable', 'string', 'max:50'],
            'handphone_lama' => ['nullable', 'string', 'max:100'],
            'email_lama' => ['nullable', 'string', 'max:255'],
            'media_lama' => ['required', 'string', 'max:100'],

            'id_pelanggan_baru' => ['nullable', 'string', 'max:100'],
            'nama_pelanggan_baru' => ['nullable', 'string', 'max:255'],
            'npwp_baru' => ['nullable', 'string', 'max:100'],
            'alamat_pelanggan_baru' => ['nullable', 'string'],
            'alamat_instalasi_baru' => ['nullable', 'string'],
            'pic_baru' => ['nullable', 'string', 'max:255'],
            'jabatan_baru' => ['required', 'string', 'max:255'],
            'telp_kantor_baru' => ['nullable', 'string', 'max:100'],
            'ext_baru' => ['nullable', 'string', 'max:50'],
            'handphone_baru' => ['nullable', 'string', 'max:100'],
            'email_baru' => ['nullable', 'string', 'max:255'],
            'media_baru' => ['required', 'string', 'max:100'],

            'catatan_lain' => ['nullable', 'string'],
            'tanggal_efektif' => ['required', 'date'],
            'status' => ['required', 'in:pending,progress,selesai,batal'],
            'attachment_files' => ['nullable', 'array'],
            'attachment_files.*' => ['file', 'max:10240'],
        ]);

        unset($validated['attachment_files']);

        $validated['layanan_lama'] = $this->parseRepeater($request->input('layanan_lama'), false);
        $validated['kecepatan_lama'] = $this->parseRepeater($request->input('kecepatan_lama'), true);
        $validated['biaya_instalasi_lama'] = $this->parseRepeater($request->input('biaya_instalasi_lama'), true);
        $validated['biaya_bulanan_lama'] = $this->parseRepeater($request->input('biaya_bulanan_lama'), true);

        $validated['layanan_baru'] = $this->parseRepeater($request->input('layanan_baru'), false);
        $validated['kecepatan_baru'] = $this->parseRepeater($request->input('kecepatan_baru'), true);
        $validated['biaya_instalasi_baru'] = $this->parseRepeater($request->input('biaya_instalasi_baru'), true);
        $validated['biaya_bulanan_baru'] = $this->parseRepeater($request->input('biaya_bulanan_baru'), true);

        return $validated;
    }

    private function parseRepeater(mixed $raw, bool $numericOnly): array
    {
        if (is_string($raw)) {
            $decoded = json_decode($raw, true);
            $raw = is_array($decoded) ? $decoded : [];
        }
        if (! is_array($raw)) {
            return [];
        }

        return collect($raw)
            ->map(function ($entry) use ($numericOnly) {
                $val = is_array($entry) ? ($entry['item'] ?? '') : (string) $entry;
                $val = $numericOnly ? preg_replace('/\D/', '', (string) $val) : trim((string) $val);
                return ['item' => $val];
            })
            ->filter(fn ($entry) => $entry['item'] !== '')
            ->values()
            ->all();
    }
}
