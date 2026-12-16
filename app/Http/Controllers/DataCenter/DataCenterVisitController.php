<?php

namespace App\Http\Controllers\DataCenter;

use App\Http\Controllers\Controller;
use App\Models\AppSetting;
use App\Models\DataCenterVisit;
use App\Services\GoWAClient;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\URL;
use Inertia\Inertia;
use Inertia\Response;

class DataCenterVisitController extends Controller
{
    public function index(Request $request): Response
    {
        $search = trim((string) $request->input('search', ''));
        $type = (string) $request->input('type', '');
        $status = (string) $request->input('status_kunjungan', '');
        $lokasi = (string) $request->input('lokasi_datacenter', '');
        $perPage = (int) $request->input('per_page', 10);
        if (! in_array($perPage, [10, 25, 50, 100], true)) {
            $perPage = 10;
        }

        $query = DataCenterVisit::query();

        if ($search !== '') {
            $query->where(function ($q) use ($search) {
                $q->where('nama_perusahaan', 'like', "%{$search}%")
                    ->orWhere('tujuan_kunjungan', 'like', "%{$search}%")
                    ->orWhere('lokasi_datacenter', 'like', "%{$search}%")
                    ->orWhere('catatan_kunjungan', 'like', "%{$search}%")
                    ->orWhere('pic_internal', 'like', "%{$search}%")
                    ->orWhere('pic_external', 'like', "%{$search}%");
            });
        }

        if ($type !== '') {
            $query->where('type', $type);
        }
        if ($status !== '') {
            $query->where('status_kunjungan', $status);
        }
        if ($lokasi !== '') {
            $query->where('lokasi_datacenter', $lokasi);
        }

        $records = $query
            ->orderByDesc('tanggal_kunjungan')
            ->orderByDesc('id')
            ->paginate($perPage)
            ->withQueryString();

        return Inertia::render('DataCenter/DataCenterVisits', [
            'records' => $records,
            'filters' => [
                'search' => $search,
                'type' => $type,
                'status_kunjungan' => $status,
                'lokasi_datacenter' => $lokasi,
                'per_page' => $perPage,
            ],
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $this->validatePayload($request);

        $ktpPaths = [];
        if ($validated['type'] === 'external' && $request->hasFile('upload_ktp_files')) {
            foreach ($request->file('upload_ktp_files') as $file) {
                if ($file && $file->isValid()) {
                    $ktpPaths[] = $file->store('datacenter-visits/ktp', 'public');
                }
            }
        }

        DataCenterVisit::create([
            'type' => $validated['type'],
            'nama_perusahaan' => $validated['type'] === 'internal'
                ? 'PT Global Media Data Prima'
                : ($validated['nama_perusahaan'] ?? ''),
            'tujuan_kunjungan' => $validated['tujuan_kunjungan'],
            'lokasi_datacenter' => $validated['lokasi_datacenter'],
            'nama_rack' => $validated['nama_rack'],
            'tanggal_kunjungan' => $validated['tanggal_kunjungan'],
            'pic_internal' => $this->normalizePics($validated['pic_internal']),
            'pic_external' => $validated['type'] === 'external'
                ? $this->normalizePics($validated['pic_external'] ?? [])
                : [],
            'upload_ktp' => $ktpPaths,
            'catatan_kunjungan' => $validated['catatan_kunjungan'] ?? null,
            'status_kunjungan' => $validated['status_kunjungan'] ?? 'pending',
        ]);

        return back()->with('success', 'Kunjungan Data Center berhasil dibuat.');
    }

    public function update(Request $request, DataCenterVisit $dataCenterVisit): RedirectResponse
    {
        $validated = $this->validatePayload($request);

        $keptPaths = is_array($request->input('existing_ktp'))
            ? array_values(array_filter($request->input('existing_ktp')))
            : (is_array($dataCenterVisit->upload_ktp) ? $dataCenterVisit->upload_ktp : []);

        // Delete removed KTP files
        $oldPaths = is_array($dataCenterVisit->upload_ktp) ? $dataCenterVisit->upload_ktp : [];
        foreach (array_diff($oldPaths, $keptPaths) as $removed) {
            if (is_string($removed) && Storage::disk('public')->exists($removed)) {
                Storage::disk('public')->delete($removed);
            }
        }

        if ($validated['type'] === 'external' && $request->hasFile('upload_ktp_files')) {
            foreach ($request->file('upload_ktp_files') as $file) {
                if ($file && $file->isValid()) {
                    $keptPaths[] = $file->store('datacenter-visits/ktp', 'public');
                }
            }
        } elseif ($validated['type'] === 'internal') {
            $keptPaths = [];
        }

        $dataCenterVisit->update([
            'type' => $validated['type'],
            'nama_perusahaan' => $validated['type'] === 'internal'
                ? 'PT Global Media Data Prima'
                : ($validated['nama_perusahaan'] ?? ''),
            'tujuan_kunjungan' => $validated['tujuan_kunjungan'],
            'lokasi_datacenter' => $validated['lokasi_datacenter'],
            'nama_rack' => $validated['nama_rack'],
            'tanggal_kunjungan' => $validated['tanggal_kunjungan'],
            'pic_internal' => $this->normalizePics($validated['pic_internal']),
            'pic_external' => $validated['type'] === 'external'
                ? $this->normalizePics($validated['pic_external'] ?? [])
                : [],
            'upload_ktp' => $keptPaths,
            'catatan_kunjungan' => $validated['catatan_kunjungan'] ?? null,
            'status_kunjungan' => $validated['status_kunjungan'] ?? $dataCenterVisit->status_kunjungan,
        ]);

        return back()->with('success', 'Data Kunjungan Data Center berhasil diperbarui.');
    }

    public function sendWhatsappApproval(DataCenterVisit $dataCenterVisit): RedirectResponse
    {
        $to = AppSetting::whatsappRecipients()['dc_visit_approval'] ?? '';
        if (empty($to)) {
            return back()->with('error', 'Nomor tujuan WhatsApp untuk approval Kunjungan Data Center belum diatur di menu Settings.');
        }

        $approveUrl = URL::temporarySignedRoute(
            'data-center-visit.approval',
            now()->addHours(24),
            ['record' => $dataCenterVisit->id, 'action' => 'approve']
        );
        $rejectUrl = URL::temporarySignedRoute(
            'data-center-visit.approval',
            now()->addHours(24),
            ['record' => $dataCenterVisit->id, 'action' => 'reject']
        );

        $picInternal = collect($dataCenterVisit->pic_internal ?? [])
            ->pluck('name')
            ->filter()
            ->implode(', ') ?: '-';

        $message = sprintf(
            "Permintaan Approval Kunjungan Data Center\n\nID: %d\nTipe: %s\nPerusahaan: %s\nTujuan: %s\nLokasi: %s\nTanggal: %s\nPIC Internal: %s\n\nSilakan klik salah satu link berikut:\n\nAPPROVE:\n%s\n\nREJECT:\n%s",
            $dataCenterVisit->id,
            ucfirst($dataCenterVisit->type),
            $dataCenterVisit->nama_perusahaan ?? '-',
            $dataCenterVisit->tujuan_kunjungan ?? '-',
            $dataCenterVisit->lokasi_datacenter ?? '-',
            optional($dataCenterVisit->tanggal_kunjungan)->format('d M Y') ?? '-',
            $picInternal,
            $approveUrl,
            $rejectUrl
        );

        $sent = GoWAClient::sendText($to, $message);

        if ($sent) {
            return back()->with('success', 'Pesan approval telah dikirim ke WhatsApp.');
        }

        return back()->with('error', 'Terjadi kesalahan saat mengirim pesan WhatsApp. Periksa log untuk detail.');
    }

    public function destroy(DataCenterVisit $dataCenterVisit): RedirectResponse
    {
        foreach ((array) ($dataCenterVisit->upload_ktp ?? []) as $path) {
            if (is_string($path) && Storage::disk('public')->exists($path)) {
                Storage::disk('public')->delete($path);
            }
        }
        $dataCenterVisit->delete();

        return back()->with('success', 'Kunjungan Data Center berhasil dihapus.');
    }

    public function bulkDestroy(Request $request): RedirectResponse
    {
        $ids = $request->validate([
            'ids' => ['required', 'array', 'min:1'],
            'ids.*' => ['integer'],
        ])['ids'];

        $visits = DataCenterVisit::whereIn('id', $ids)->get();
        foreach ($visits as $visit) {
            foreach ((array) ($visit->upload_ktp ?? []) as $path) {
                if (is_string($path) && Storage::disk('public')->exists($path)) {
                    Storage::disk('public')->delete($path);
                }
            }
            $visit->delete();
        }

        return back()->with('success', count($ids) . ' data Kunjungan Data Center berhasil dihapus.');
    }

    private function validatePayload(Request $request): array
    {
        return $request->validate([
            'type' => ['required', 'in:internal,external'],
            'nama_perusahaan' => ['nullable', 'string', 'max:255'],
            'tujuan_kunjungan' => ['required', 'in:install,cabut,troubleshoot,audit,lainnya'],
            'lokasi_datacenter' => ['required', 'in:IDC-3D,Cyber APJII,Equinix'],
            'nama_rack' => ['required', 'array', 'min:1'],
            'nama_rack.*' => ['string', 'max:100'],
            'tanggal_kunjungan' => ['required', 'date'],
            'pic_internal' => ['required', 'array', 'min:1'],
            'pic_internal.*.name' => ['required', 'string', 'max:255'],
            'pic_external' => ['nullable', 'array'],
            'pic_external.*.name' => ['nullable', 'string', 'max:255'],
            'upload_ktp_files' => ['nullable', 'array'],
            'upload_ktp_files.*' => ['image', 'max:10240'],
            'catatan_kunjungan' => ['nullable', 'string'],
            'status_kunjungan' => ['nullable', 'in:pending,approved,rejected'],
        ], [
            'pic_internal.min' => 'PIC Internal minimal harus 1 orang.',
        ]);
    }

    private function normalizePics(array $pics): array
    {
        return collect($pics)
            ->map(fn ($item) => ['name' => trim((string) (is_array($item) ? ($item['name'] ?? '') : $item))])
            ->filter(fn ($item) => $item['name'] !== '')
            ->values()
            ->all();
    }
}
