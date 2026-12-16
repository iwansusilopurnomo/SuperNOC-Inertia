<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class GoodsIn extends Model
{
    protected $casts = [
        'rack_perangkat' => 'array',
        'items' => 'array',
    ];

    protected $fillable = [
        'nama_pelanggan',
        'vendor_perangkat',
        'jenis_perangkat',
        'tipe_perangkat',
        'sn_perangkat',
        'items',
        'tanggal_perangkat',
        'dc_perangkat',
        'rack_perangkat',
        'sfp_perangkat',
        'pc_perangkat',
        'owner_perangkat',
        'status_perangkat',
        'deskripsi_perangkat',
    ];
}
