<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class DaftarVendor extends Model
{
    protected $fillable = [
        'nama_vendor',
        'alamat_vendor',
        'nama_sales',
        'telp_sales',
        'acc_vendor',
        'otc_vendor',
        'payment_vendor',
    ];
}
