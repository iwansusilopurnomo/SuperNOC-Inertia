<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Cache;

class DataInventory extends Model
{
    public function barangKeluar()
        {
            return $this->hasMany(DataBarangKeluar::class);
        }
    protected static function booted()
    {
        static::created(function () {
            Cache::forget('inventory_stats_overview');
        });

        static::updated(function () {
            Cache::forget('inventory_stats_overview');
        });

        static::deleted(function () {
            Cache::forget('inventory_stats_overview');
        });
    }

    protected $fillable = [
        'nama_perangkat',
        'kategori_perangkat',
        'vendor_perangkat',
        'tipe_perangkat',
        'sn_perangkat',
        'jumlah_perangkat',
        'lokasi_perangkat',
        'tanggal_perangkat',
        'status_perangkat',
        'keterangan_perangkat',
    ];
}
