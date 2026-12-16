<?php

namespace App\Observers;

use App\Models\PurchaseOrder;
use App\Models\DaftarMetro;

class PurchaseOrderObserver
{
    protected function mapStatus(string|null $status): string
    {
        if (! $status) return 'pending';

        $s = strtolower((string) $status);

        return match (true) {
            in_array($s, ['sent', 'terkirim']) => 'progress',
            in_array($s, ['pending', 'menunggu']) => 'pending',
            in_array($s, ['rejected', 'ditolak']) => 'deleted',
            in_array($s, ['canceled', 'dibatalkan']) => 'deleted',
            in_array($s, ['completed', 'selesai']) => 'aktif',
            default => 'pending',
        };
    }

    public function created(PurchaseOrder $po): void
    {
        $status_metro = $this->mapStatus($po->status_po);

        if ($status_metro === 'deleted') {
            return; // do not create metro for rejected/canceled
        }

        DaftarMetro::create([
            'nama_pelanggan' => $po->nama_pelanggan,
            'nama_metro' => $po->nama_vendor,
            'site_metro' => null,
            'kapasitas_metro' => $po->kapasitas_po,
            'id_metro' => null,
            'alamat_terminate' => $po->alamat_lastmile,
            'alamat_originate' => null,
            'aktivasi_metro' => null,
            'nama_sales' => (function() use ($po) {
                $name = trim((string) ($po->nama_vendor ?? ''));

                $vendor = \App\Models\DaftarVendor::whereRaw('LOWER(nama_vendor) = ?', [strtolower($name)])->first();

                if (! $vendor) {
                    $vendor = \App\Models\DaftarVendor::where('nama_vendor', 'like', "%{$name}%")->first();
                }

                return $vendor?->nama_sales ?? null;
            })(),
            'status_metro' => $status_metro === 'deleted' ? 'pending' : $status_metro,
        ]);
    }

    public function updated(PurchaseOrder $po): void
    {
        $metro = DaftarMetro::where('nama_pelanggan', $po->nama_pelanggan)->first();

        if (! $metro) {
            return;
        }

        $mapped = $this->mapStatus($po->status_po);

        switch ($mapped) {
            case 'progress':
                $metro->update(['status_metro' => 'progress']);
                break;
            case 'pending':
                $metro->update(['status_metro' => 'pending']);
                break;
            case 'deleted':
                $metro->delete();
                break;
            case 'aktif':
                $metro->update(['status_metro' => 'aktif']);
                break;
        }
    }

    public function deleted(PurchaseOrder $po): void
    {
        DaftarMetro::where('nama_pelanggan', $po->nama_pelanggan)->delete();
    }
}
