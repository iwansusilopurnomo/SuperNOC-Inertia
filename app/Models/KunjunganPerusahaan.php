<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class KunjunganPerusahaan extends Model
{
    protected $fillable = [
        'nama_teknisi',
        'nama_perusahaan',
        'tujuan_kunjungan',
        'pic_perusahaan',
        'keterangan_kunjungan',
        'tanggal_kunjungan',
        'paraf_teknisi',
        'paraf_pic',
    ];
}
