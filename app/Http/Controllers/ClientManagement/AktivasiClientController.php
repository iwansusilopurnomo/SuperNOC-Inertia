<?php

namespace App\Http\Controllers\ClientManagement;

use App\Http\Controllers\Controller;
use App\Models\DaftarAktivasiClient;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class AktivasiClientController extends Controller
{
    private const IMAGE_FIELDS = [
        'screenshot_drop_port_scan',
        'screenshot_mac_telnet',
        'screenshot_ip_service',
        'screenshot_backup_router',
        'screenshot_port_knocking',
        'screenshot_the_dude',
        'screenshot_mrtg',
    ];

    public function index(Request $request): Response
    {
        $search = trim((string) $request->input('search', ''));
        $perPage = min(100, max(10, (int) $request->input('per_page', 15)));

        $query = DaftarAktivasiClient::query();

        if ($search !== '') {
            $query->where(function ($q) use ($search) {
                $q->where('nama_pelanggan', 'like', "%{$search}%")
                    ->orWhere('nama_layanan', 'like', "%{$search}%")
                    ->orWhere('nama_metro', 'like', "%{$search}%")
                    ->orWhere('site_metro', 'like', "%{$search}%")
                    ->orWhere('vlan_id', 'like', "%{$search}%");
            });
        }

        $records = $query
            ->orderByDesc('activation_date')
            ->orderByDesc('id')
            ->paginate($perPage)
            ->withQueryString();

        return Inertia::render('ClientManagement/AktivasiClients', [
            'records' => $records,
            'filters' => [
                'search' => $search,
                'per_page' => $perPage,
            ],
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        DaftarAktivasiClient::create($this->validatePayload($request));
        return back()->with('success', 'Data aktivasi client berhasil ditambahkan.');
    }

    public function update(Request $request, DaftarAktivasiClient $aktivasiClient): RedirectResponse
    {
        $aktivasiClient->update($this->validatePayload($request, $aktivasiClient));
        return back()->with('success', 'Data aktivasi client berhasil diperbarui.');
    }

    public function destroy(DaftarAktivasiClient $aktivasiClient): RedirectResponse
    {
        $aktivasiClient->delete();
        return back()->with('success', 'Data aktivasi client berhasil dihapus.');
    }

    public function bulkDestroy(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'ids' => ['required', 'array', 'min:1'],
            'ids.*' => ['integer'],
        ]);

        $deleted = DaftarAktivasiClient::whereIn('id', $validated['ids'])->delete();
        return back()->with('success', "{$deleted} data aktivasi client berhasil dihapus.");
    }

    private function validatePayload(Request $request, ?DaftarAktivasiClient $existing = null): array
    {
        $rules = [
            'nama_pelanggan' => ['required', 'string', 'max:255'],
            'nama_layanan' => ['required', 'string', 'max:255'],
            'kapasitas_layanan' => ['required', 'string', 'max:255'],
            'vlan_id' => ['required', 'string', 'max:100'],
            'nama_metro' => ['required', 'string', 'max:255'],
            'site_metro' => ['required', 'string', 'max:255'],
            'kapasitas_metro' => ['required', 'string', 'max:255'],
            'activation_date' => ['required', 'date'],
            'username_router' => ['nullable', 'string', 'max:255'],
            'password_router' => ['nullable', 'string', 'max:255'],
            'username_mrtg' => ['required', 'string', 'max:255'],
            'password_mrtg' => ['required', 'string', 'max:255'],
            'use_firewall_drop_port_scan' => ['boolean'],
            'use_mac_telnet_config' => ['boolean'],
            'use_ip_service' => ['boolean'],
            'ip_service' => ['nullable', 'string', 'max:255'],
            'use_backup_router' => ['boolean'],
            'use_port_knocking' => ['boolean'],
            'port_knocking' => ['nullable', 'string', 'max:255'],
            'use_romon' => ['boolean'],
            'router_gateway_romon' => ['nullable', 'string', 'max:255'],
            'password_romon' => ['nullable', 'string', 'max:255'],
            'keterangan_lainnya' => ['nullable', 'string'],
        ];

        foreach (self::IMAGE_FIELDS as $imgField) {
            if ($request->hasFile($imgField)) {
                $rules[$imgField] = ['nullable', 'image', 'max:10240'];
            }
        }

        $validated = $request->validate($rules);

        foreach (self::IMAGE_FIELDS as $imgField) {
            if ($request->hasFile($imgField)) {
                $validated[$imgField] = $request->file($imgField)->store('monitoring/screenshots', 'public');
            } elseif ($existing) {
                unset($validated[$imgField]);
            }
        }

        return $validated;
    }
}
