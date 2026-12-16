<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;
use Illuminate\Support\Facades\Cache;

class DataBarangKeluar extends Model
{
    protected $fillable = [
        'data_inventory_id', 
        'jumlah_keluar', 
        'tanggal_keluar', 
        'keterangan_keluar', 
        'foto_keluar', 
        'lokasi_keluar',
        'slug'
    ];

    public function inventory()
    {
        return $this->belongsTo(DataInventory::class, 'data_inventory_id');
    }

    protected static function booted()
    {
        static::created(function ($barangKeluar) {
            $barangKeluar->inventory->decrement('jumlah_perangkat', $barangKeluar->jumlah_keluar);

            $barangKeluar->update([
                'slug' => Str::slug('OUT-' . now()->format('Ymd') . '-' . $barangKeluar->id)
            ]);

            Cache::forget('inventory_stats_overview');
        });

        static::deleted(function ($barangKeluar) {
            $barangKeluar->inventory->increment('jumlah_perangkat', $barangKeluar->jumlah_keluar);
            
            Cache::forget('inventory_stats_overview');
        });
    }

    public function getRouteKeyName(): string
    {
        return 'slug';
    }
}