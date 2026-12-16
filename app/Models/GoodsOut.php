<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class GoodsOut extends Model
{
    protected $casts = [
        'rack_perangkat' => 'array',
    ];

    protected $fillable = [
        'nama_pelanggan',
        'vendor_perangkat',
        'jenis_perangkat',
        'tipe_perangkat',
        'sn_perangkat',
        'tanggal_perangkat',
        'dc_perangkat',
        'rack_perangkat',
        'sfp_perangkat',
        'pc_perangkat',
        'owner_perangkat',
        'status_perangkat',
        'deskripsi_perangkat',
    ];

    protected static function booted()
    {
        static::created(function ($goodsOut) {
            // Jika status langsung selesai saat dibuat, update status di Goods In menjadi 'Dismantle'
            if ($goodsOut->status_perangkat === 'Selesai') {
                \App\Models\GoodsIn::where('sn_perangkat', $goodsOut->sn_perangkat)
                    ->where('status_perangkat', '!=', 'Dismantle')
                    ->update(['status_perangkat' => 'Dismantle']);
            }
        });

        static::updated(function ($goodsOut) {
            // Jika status diubah menjadi selesai, update status di Goods In menjadi 'Dismantle'
            if ($goodsOut->isDirty('status_perangkat') && $goodsOut->status_perangkat === 'Selesai') {
                \App\Models\GoodsIn::where('sn_perangkat', $goodsOut->sn_perangkat)
                    ->where('status_perangkat', '!=', 'Dismantle')
                    ->update(['status_perangkat' => 'Dismantle']);
            }
        });
    }
}
