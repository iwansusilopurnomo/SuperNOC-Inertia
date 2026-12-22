<?php

namespace App\Http\Controllers\DataCenter;

use App\Http\Controllers\Controller;
use App\Models\DataInterkoneksi;
use App\Models\DataOTB;
use App\Models\Reseller;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class DataInterkoneksiController extends Controller
{
    public function index(Request $request): Response
    {
        $search = trim((string) $request->input('search', ''));
        $arah = (string) $request->input('arah_interkoneksi', '');
        $tujuan = (string) $request->input('tujuan_interkoneksi', '');
        $status = (string) $request->input('status_interkoneksi', '');
        $perPage = (int) $request->input('per_page', 10);
        if (! in_array($perPage, [10, 25, 50, 200], true)) {
            $perPage = 10;
        }

        $query = DataInterkoneksi::query()->with('tujuanOTB:id,nama_otb,nama_rack,jenis_perangkat,kapasitas_otb');

        if ($search !== '') {
            $query->where(function ($q) use ($search) {
                $q->where('label_interkoneksi', 'like', "%{$search}%")
                    ->orWhere('tenant_interkoneksi', 'like', "%{$search}%")
                    ->orWhere('nama_pelanggan', 'like', "%{$search}%")
                    ->orWhere('dest_interkoneksi', 'like', "%{$search}%")
                    ->orWhere('port_otb', 'like', "%{$search}%")
                    ->orWhere('port_mmr', 'like', "%{$search}%")
                    ->orWhere('port_switch', 'like', "%{$search}%")
                    ->orWhere('kapasitas_interkoneksi', 'like', "%{$search}%")
                    ->orWhere('keterangan_interkoneksi', 'like', "%{$search}%")
                    ->orWhereHas('tujuanOTB', fn ($sub) => $sub->where('nama_otb', 'like', "%{$search}%"));
            });
        }

        if ($arah !== '') {
            $query->where('arah_interkoneksi', $arah);
        }
        if ($tujuan !== '') {
            $query->where('tujuan_interkoneksi', $tujuan);
        }
        if ($status !== '') {
            $query->where('status_interkoneksi', $status);
        }

        $records = $query
            ->orderByDesc('created_at')
            ->orderByDesc('id')
            ->paginate($perPage)
            ->withQueryString();

        // Precompute used ports per OTB for instant cascading port selector
        $usedPortsRaw = DataInterkoneksi::query()
            ->whereNotNull('tujuan_interkoneksi')
            ->get(['tujuan_interkoneksi', 'port_otb', 'port_mmr']);

        $usedOtbById = [];
        $usedMmrById = [];
        foreach ($usedPortsRaw as $row) {
            $oid = (int) $row->tujuan_interkoneksi;
            if ($row->port_otb) {
                $usedOtbById[$oid][] = $row->port_otb;
            }
            if ($row->port_mmr) {
                $usedMmrById[$oid][] = $row->port_mmr;
            }
        }

        $otbs = DataOTB::query()
            ->orderBy('nama_otb')
            ->get(['id', 'nama_otb', 'nama_rack', 'jenis_perangkat', 'kapasitas_otb', 'terpakai_otb', 'sisa_otb'])
            ->map(function ($otb) use ($usedOtbById, $usedMmrById) {
                return [
                    'id' => $otb->id,
                    'nama_otb' => $otb->nama_otb,
                    'nama_rack' => $otb->nama_rack ?? [],
                    'jenis_perangkat' => $otb->jenis_perangkat,
                    'kapasitas_otb' => (int) $otb->kapasitas_otb,
                    'used_otb_ports' => array_values(array_unique($usedOtbById[$otb->id] ?? [])),
                    'used_mmr_ports' => array_values(array_unique($usedMmrById[$otb->id] ?? [])),
                ];
            })
            ->values();

        $customerOptions = Reseller::query()
            ->select(['name', 'full_name'])
            ->orderBy('name')
            ->get()
            ->map(function ($item) {
                $label = trim((string) ($item->full_name ?: $item->name));
                return ['value' => $label, 'label' => $label];
            })
            ->filter(fn ($opt) => $opt['value'] !== '')
            ->unique('value')
            ->values();

        return Inertia::render('DataCenter/DataInterkoneksis', [
            'records' => $records,
            'otbs' => $otbs,
            'customerOptions' => $customerOptions,
            'filters' => [
                'search' => $search,
                'arah_interkoneksi' => $arah,
                'tujuan_interkoneksi' => $tujuan,
                'status_interkoneksi' => $status,
                'per_page' => $perPage,
            ],
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $this->validatePayload($request);
        DataInterkoneksi::create($validated);

        return back()->with('success', 'Data Interkoneksi berhasil ditambahkan.');
    }

    public function update(Request $request, DataInterkoneksi $dataInterkoneksi): RedirectResponse
    {
        $validated = $this->validatePayload($request);
        $dataInterkoneksi->update($validated);

        return back()->with('success', 'Data Interkoneksi berhasil diperbarui.');
    }

    public function destroy(DataInterkoneksi $dataInterkoneksi): RedirectResponse
    {
        $dataInterkoneksi->delete();

        return back()->with('success', 'Data Interkoneksi berhasil dihapus.');
    }

    public function bulkDestroy(Request $request): RedirectResponse
    {
        $ids = $request->validate([
            'ids' => ['required', 'array', 'min:1'],
            'ids.*' => ['integer'],
        ])['ids'];

        // Delete individually so model booted() recalculates OTB port counts accurately
        DataInterkoneksi::whereIn('id', $ids)->get()->each->delete();

        return back()->with('success', count($ids) . ' data Interkoneksi berhasil dihapus.');
    }

    private function validatePayload(Request $request): array
    {
        $arah = (string) $request->input('arah_interkoneksi', '');

        $data = $request->validate([
            'label_interkoneksi' => ['required', 'string', 'max:255'],
            'tenant_interkoneksi' => ['required', 'string', 'max:255'],
            'nama_pelanggan' => ['required', 'string', 'max:255'],
            'dest_interkoneksi' => ['required', 'string', 'max:255'],
            'arah_interkoneksi' => ['required', 'in:rack,otb,mmr'],
            'tujuan_interkoneksi' => ['required', 'integer', 'exists:data_o_t_b_s,id'],
            'port_otb' => [$arah !== 'mmr' ? 'required' : 'nullable', 'string', 'max:100'],
            'port_mmr' => [$arah === 'mmr' ? 'required' : 'nullable', 'string', 'max:100'],
            'port_switch' => ['nullable', 'string', 'max:100'],
            'kabel_interkoneksi' => ['required', 'in:Fiber Optic,UTP'],
            'sfp_interkoneksi' => ['required', 'in:GMDP,Pelanggan'],
            'tipe_sfp' => ['nullable', 'string', 'max:100'],
            'tanggal_interkoneksi' => ['nullable', 'date'],
            'kapasitas_interkoneksi' => ['nullable', 'string', 'max:100'],
            'status_interkoneksi' => ['required', 'in:Aktif,Dismantle,Progress'],
            'keterangan_interkoneksi' => ['nullable', 'string'],
        ]);

        if ($arah === 'mmr') {
            $data['port_otb'] = null;
            $data['port_switch'] = null;
        } else {
            $data['port_mmr'] = null;
        }

        return $data;
    }
}
