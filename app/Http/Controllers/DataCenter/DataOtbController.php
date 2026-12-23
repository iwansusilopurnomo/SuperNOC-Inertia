<?php

namespace App\Http\Controllers\DataCenter;

use App\Http\Controllers\Controller;
use App\Models\DataOTB;
use App\Models\DataOtbPort;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;

class DataOtbController extends Controller
{
    public function index(Request $request): Response
    {
        $search = trim((string) $request->input('search', ''));
        $namaRack = (string) $request->input('nama_rack', '');
        $jenisPerangkat = (string) $request->input('jenis_perangkat', '');
        $lokasiOtb = (string) $request->input('lokasi_otb', '');
        $perPage = (int) $request->input('per_page', 10);
        if (! in_array($perPage, [10, 25, 50, 200], true)) {
            $perPage = 10;
        }

        $query = DataOTB::query();

        if ($search !== '') {
            $query->where(function ($q) use ($search) {
                $q->where('nama_otb', 'like', "%{$search}%")
                    ->orWhere('nama_rack', 'like', "%{$search}%")
                    ->orWhere('kabel_otb', 'like', "%{$search}%")
                    ->orWhere('lokasi_otb', 'like', "%{$search}%")
                    ->orWhere('vendor_perangkat', 'like', "%{$search}%")
                    ->orWhere('jenis_perangkat', 'like', "%{$search}%")
                    ->orWhere('tipe_perangkat', 'like', "%{$search}%")
                    ->orWhere('sn_perangkat', 'like', "%{$search}%");
            });
        }

        if ($namaRack !== '') {
            $query->whereJsonContains('nama_rack', $namaRack);
        }
        if ($jenisPerangkat !== '') {
            $query->where('jenis_perangkat', $jenisPerangkat);
        }
        if ($lokasiOtb !== '') {
            $query->where('lokasi_otb', $lokasiOtb);
        }

        $records = $query
            ->orderByDesc('created_at')
            ->orderByDesc('id')
            ->paginate($perPage)
            ->withQueryString();

        $racks = DataOTB::query()
            ->pluck('nama_rack')
            ->flatten()
            ->unique()
            ->filter()
            ->sort()
            ->values()
            ->all();

        return Inertia::render('DataCenter/DataOtbs', [
            'records' => $records,
            'filters' => [
                'search' => $search,
                'nama_rack' => $namaRack,
                'jenis_perangkat' => $jenisPerangkat,
                'lokasi_otb' => $lokasiOtb,
                'per_page' => $perPage,
            ],
            'filterOptions' => [
                'racks' => $racks,
                'types' => DataOTB::query()->whereNotNull('jenis_perangkat')->distinct()->orderBy('jenis_perangkat')->pluck('jenis_perangkat')->values()->all(),
                'locations' => DataOTB::query()->whereNotNull('lokasi_otb')->distinct()->orderBy('lokasi_otb')->pluck('lokasi_otb')->values()->all(),
            ],
        ]);
    }

    public function show(DataOTB $dataOtb): Response|RedirectResponse
    {
        if (! $this->supportsPortVisualization($dataOtb)) {
            return redirect('/data-otb')->with('error', 'Visualisasi port tidak tersedia untuk perangkat jenis Switch.');
        }

        $capacity = max(0, (int) $dataOtb->kapasitas_otb);
        $manualPorts = $dataOtb->ports()->get()->keyBy('port_number');

        $interkoneksiByPort = [];
        $interkoneksis = $dataOtb->dataInterkoneksis()->get([
            'id',
            'label_interkoneksi',
            'tenant_interkoneksi',
            'nama_pelanggan',
            'dest_interkoneksi',
            'arah_interkoneksi',
            'port_otb',
            'port_mmr',
            'port_switch',
            'kabel_interkoneksi',
            'sfp_interkoneksi',
            'tipe_sfp',
            'kapasitas_interkoneksi',
            'status_interkoneksi',
            'keterangan_interkoneksi',
        ]);

        foreach ($interkoneksis as $ikn) {
            $raw = $ikn->port_otb ?: $ikn->port_mmr;
            if (! $raw || ! preg_match('/(\d+)/', $raw, $m)) {
                continue;
            }
            $num = (int) $m[1];
            $interkoneksiByPort[$num] = [
                'id' => $ikn->id,
                'label_interkoneksi' => $ikn->label_interkoneksi,
                'tenant_interkoneksi' => $ikn->tenant_interkoneksi,
                'nama_pelanggan' => $ikn->nama_pelanggan,
                'dest_interkoneksi' => $ikn->dest_interkoneksi,
                'arah_interkoneksi' => $ikn->arah_interkoneksi,
                'port_label' => $raw,
                'port_switch' => $ikn->port_switch,
                'kabel_interkoneksi' => $ikn->kabel_interkoneksi,
                'sfp_interkoneksi' => $ikn->sfp_interkoneksi,
                'tipe_sfp' => $ikn->tipe_sfp,
                'kapasitas_interkoneksi' => $ikn->kapasitas_interkoneksi,
                'status_interkoneksi' => $ikn->status_interkoneksi,
                'keterangan_interkoneksi' => $ikn->keterangan_interkoneksi,
            ];
        }

        $ports = [];
        for ($i = 1; $i <= $capacity; $i++) {
            /** @var DataOtbPort|null $manual */
            $manual = $manualPorts->get($i);
            $ikn = $interkoneksiByPort[$i] ?? null;

            $status = $manual?->status;
            if (! $status) {
                $status = $ikn ? $this->mapInterkoneksiStatus($ikn['status_interkoneksi']) : 'kosong';
            }

            $ports[] = [
                'port_number' => $i,
                'status' => $status,
                'deskripsi' => $manual?->deskripsi ?? '',
                'keterangan' => $manual?->keterangan ?? '',
                'has_manual' => $manual !== null,
                'interkoneksi' => $ikn,
            ];
        }

        return Inertia::render('DataCenter/DataOtbPorts', [
            'otb' => [
                'id' => $dataOtb->id,
                'nama_otb' => $dataOtb->nama_otb,
                'nama_rack' => $dataOtb->nama_rack ?? [],
                'lokasi_otb' => $dataOtb->lokasi_otb,
                'jenis_perangkat' => $dataOtb->jenis_perangkat,
                'tipe_perangkat' => $dataOtb->tipe_perangkat,
                'vendor_perangkat' => $dataOtb->vendor_perangkat,
                'kabel_otb' => $dataOtb->kabel_otb,
                'sn_perangkat' => $dataOtb->sn_perangkat,
                'kapasitas_otb' => $capacity,
                'terpakai_otb' => (int) $dataOtb->terpakai_otb,
                'sisa_otb' => (int) $dataOtb->sisa_otb,
            ],
            'ports' => $ports,
        ]);
    }

    public function updatePort(Request $request, DataOTB $dataOtb, int $portNumber): RedirectResponse
    {
        if (! $this->supportsPortVisualization($dataOtb)) {
            abort(404);
        }

        $maxPort = max(1, (int) $dataOtb->kapasitas_otb);
        if ($portNumber < 1 || $portNumber > $maxPort) {
            abort(404);
        }

        $validated = $request->validate([
            'status' => ['required', Rule::in(DataOtbPort::STATUSES)],
            'deskripsi' => ['nullable', 'string', 'max:255'],
            'keterangan' => ['nullable', 'string', 'max:2000'],
        ]);

        $deskripsi = trim((string) ($validated['deskripsi'] ?? ''));
        $keterangan = trim((string) ($validated['keterangan'] ?? ''));

        if ($validated['status'] === 'kosong' && $deskripsi === '' && $keterangan === '') {
            $dataOtb->ports()->where('port_number', $portNumber)->delete();
        } else {
            $dataOtb->ports()->updateOrCreate(
                ['port_number' => $portNumber],
                [
                    'status' => $validated['status'],
                    'deskripsi' => $deskripsi !== '' ? $deskripsi : null,
                    'keterangan' => $keterangan !== '' ? $keterangan : null,
                ]
            );
        }

        $dataOtb->recalculateUsage();

        return back()->with('success', "Port {$portNumber} berhasil diperbarui.");
    }

    public function destroyPort(DataOTB $dataOtb, int $portNumber): RedirectResponse
    {
        if (! $this->supportsPortVisualization($dataOtb)) {
            abort(404);
        }

        $dataOtb->ports()->where('port_number', $portNumber)->delete();
        $dataOtb->recalculateUsage();

        return back()->with('success', "Data manual Port {$portNumber} berhasil dikosongkan.");
    }

    private function supportsPortVisualization(DataOTB $dataOtb): bool
    {
        return strtolower(trim((string) $dataOtb->jenis_perangkat)) !== 'switch';
    }

    private function mapInterkoneksiStatus(?string $status): string
    {
        return match (strtolower((string) $status)) {
            'progress' => 'progress',
            'dismantle' => 'kosong',
            default => 'terpakai',
        };
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $this->validatePayload($request);
        DataOTB::create($validated);

        return back()->with('success', 'Data OTB berhasil ditambahkan.');
    }

    public function update(Request $request, DataOTB $dataOtb): RedirectResponse
    {
        $validated = $this->validatePayload($request);
        $dataOtb->update($validated);

        return back()->with('success', 'Data OTB berhasil diperbarui.');
    }

    public function destroy(DataOTB $dataOtb): RedirectResponse
    {
        $dataOtb->delete();

        return back()->with('success', 'Data OTB berhasil dihapus.');
    }

    public function bulkDestroy(Request $request): RedirectResponse
    {
        $ids = $request->validate([
            'ids' => ['required', 'array', 'min:1'],
            'ids.*' => ['integer'],
        ])['ids'];

        DataOTB::whereIn('id', $ids)->delete();

        return back()->with('success', count($ids) . ' data OTB berhasil dihapus.');
    }

    private function validatePayload(Request $request): array
    {
        return $request->validate([
            'lokasi_otb' => ['required', 'in:IDC-3D,Cyber APJII'],
            'nama_rack' => ['required', 'array', 'min:1'],
            'nama_rack.*' => ['string', 'max:100'],
            'nama_otb' => ['required', 'string', 'max:255'],
            'kapasitas_otb' => ['required', 'integer', 'min:0'],
            'terpakai_otb' => ['required', 'integer', 'min:0'],
            'kabel_otb' => ['nullable', 'string', 'max:255'],
            'vendor_perangkat' => ['nullable', 'string', 'max:255'],
            'jenis_perangkat' => ['nullable', 'in:Switch,OTB,ODF,Cassette,Patch Panel'],
            'tipe_perangkat' => ['nullable', 'string', 'max:255'],
            'sn_perangkat' => ['nullable', 'string', 'max:255'],
            'tanggal_perangkat' => ['nullable', 'date'],
        ]);
    }
}
