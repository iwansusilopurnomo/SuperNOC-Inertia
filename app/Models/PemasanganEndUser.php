<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class PemasanganEndUser extends Model
{
    protected $fillable = [
        'nama_enduser',
        'alamat_enduser',
        'telp_enduser',
        'active_enduser',
        'request_enduser',
        'bulanan_enduser',
        'pemasangan_enduser',
    ];

    protected $casts = [
        'active_enduser' => 'datetime',
        'request_enduser' => 'datetime',
    ];
}
