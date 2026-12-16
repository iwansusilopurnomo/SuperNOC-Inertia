<?php

namespace App\Http\Controllers;

use App\Models\ActivityLogs;
use App\Models\DaftarAktivasiClient;
use App\Models\DaftarMetro;
use App\Models\DaftarVendor;
use App\Models\EndUserLog;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class GlobalSearchController extends Controller
{
    public function __invoke(Request $request): JsonResponse
    {
        $q = trim((string) $request->input('q', ''));
        if (mb_strlen($q) < 2) {
            return response()->json(['results' => []]);
        }

        $results = [];

        $logs = ActivityLogs::query()
            ->select(['id', 'nama_pelanggan', 'issue_category', 'nama_metro', 'status_report'])
            ->where('nama_pelanggan', 'like', "%{$q}%")
            ->orWhere('issue_description', 'like', "%{$q}%")
            ->orWhere('nomor_ticket', 'like', "%{$q}%")
            ->orderByDesc('id')
            ->limit(4)
            ->get();

        foreach ($logs as $row) {
            $results[] = [
                'group' => 'Reseller Logs',
                'title' => $row->nama_pelanggan,
                'subtitle' => trim(($row->issue_category ?? '') . ' · ' . ($row->nama_metro ?? '') . ' · ' . ($row->status_report ?? '')),
                'url' => '/activity-logs?search=' . urlencode($row->nama_pelanggan),
            ];
        }

        $metros = DaftarMetro::query()
            ->select(['id', 'nama_pelanggan', 'nama_metro', 'site_metro'])
            ->where('nama_pelanggan', 'like', "%{$q}%")
            ->orWhere('id_metro', 'like', "%{$q}%")
            ->orWhere('site_metro', 'like', "%{$q}%")
            ->limit(4)
            ->get();

        foreach ($metros as $row) {
            $results[] = [
                'group' => 'Daftar Metro',
                'title' => $row->nama_pelanggan,
                'subtitle' => trim(($row->nama_metro ?? '') . ' · ' . ($row->site_metro ?? '')),
                'url' => '/daftar-metro?search=' . urlencode($row->nama_pelanggan),
            ];
        }

        $vendors = DaftarVendor::query()
            ->select(['id', 'nama_vendor', 'nama_sales'])
            ->where('nama_vendor', 'like', "%{$q}%")
            ->orWhere('nama_sales', 'like', "%{$q}%")
            ->limit(3)
            ->get();

        foreach ($vendors as $row) {
            $results[] = [
                'group' => 'Daftar Vendor',
                'title' => $row->nama_vendor,
                'subtitle' => $row->nama_sales ?: 'Vendor',
                'url' => '/daftar-vendor?search=' . urlencode($row->nama_vendor),
            ];
        }

        $aktivasi = DaftarAktivasiClient::query()
            ->select(['id', 'nama_pelanggan', 'nama_layanan'])
            ->where('nama_pelanggan', 'like', "%{$q}%")
            ->limit(3)
            ->get();

        foreach ($aktivasi as $row) {
            $results[] = [
                'group' => 'Aktivasi Reseller',
                'title' => $row->nama_pelanggan,
                'subtitle' => $row->nama_layanan ?: 'Aktivasi',
                'url' => '/aktivasi-client?search=' . urlencode($row->nama_pelanggan),
            ];
        }

        $endUsers = EndUserLog::query()
            ->select(['id', 'nama_enduser', 'nama_pop', 'status_kendala'])
            ->where('nama_enduser', 'like', "%{$q}%")
            ->limit(3)
            ->get();

        foreach ($endUsers as $row) {
            $results[] = [
                'group' => 'End User Logs',
                'title' => $row->nama_enduser,
                'subtitle' => trim(($row->nama_pop ?? '') . ' · ' . ($row->status_kendala ?? '')),
                'url' => '/end-user-logs?search=' . urlencode($row->nama_enduser),
            ];
        }

        return response()->json(['results' => $results]);
    }
}
