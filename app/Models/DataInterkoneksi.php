<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class DataInterkoneksi extends Model
{
    protected $fillable = [
        'label_interkoneksi',
        'tenant_interkoneksi',
        'nama_pelanggan',
        'dest_interkoneksi',
        'arah_interkoneksi',
        'tujuan_interkoneksi',
        'port_otb',
        'port_mmr',
        'port_switch',
        'kabel_interkoneksi',
        'tipe_sfp',
        'sfp_interkoneksi',
        'tanggal_interkoneksi',
        'kapasitas_interkoneksi',
        'status_interkoneksi',
        'keterangan_interkoneksi',
    ];

    public function tujuanOTB()
    {
        return $this->belongsTo(DataOTB::class, 'tujuan_interkoneksi');
    }

    protected static function recalculateOTB(?int $otbId): void
    {
        if (! $otbId) return;

        $otb = DataOTB::find($otbId);
        if (! $otb) return;

        $terpakai = static::where('tujuan_interkoneksi', $otbId)->count();
        $otb->terpakai_otb = $terpakai;
        $otb->save();
    }

    protected static function booted()
    {
        static::created(function ($interkoneksi) {
            static::recalculateOTB($interkoneksi->tujuan_interkoneksi);
        });

        static::updated(function ($interkoneksi) {
            $oldOtbId = $interkoneksi->getOriginal('tujuan_interkoneksi');
            $newOtbId = $interkoneksi->tujuan_interkoneksi;

            if ($oldOtbId !== $newOtbId) {
                static::recalculateOTB($oldOtbId);
                static::recalculateOTB($newOtbId);
            }
        });

        static::deleted(function ($interkoneksi) {
            static::recalculateOTB($interkoneksi->tujuan_interkoneksi);
        });
    }
}
