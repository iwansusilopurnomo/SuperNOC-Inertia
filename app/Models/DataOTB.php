<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class DataOTB extends Model
{
    protected $casts = [
        'nama_rack' => 'array',
    ];

    protected $fillable = [
        'nama_rack',
        'nama_otb',
        'kapasitas_otb',
        'terpakai_otb',
        'sisa_otb',
        'kabel_otb',
        'lokasi_otb',
        'vendor_perangkat',
        'jenis_perangkat',
        'tipe_perangkat',
        'sn_perangkat',
        'tanggal_perangkat',
    ];

    protected static function booted()
    {
        static::saving(function ($otb) {
            $otb->sisa_otb = $otb->kapasitas_otb - $otb->terpakai_otb;
        });
    }

    public function dataInterkoneksis()
    {
        return $this->hasMany(DataInterkoneksi::class, 'tujuan_interkoneksi');
    }
}
