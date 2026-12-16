<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class PurchaseOrder extends Model
{
    protected $fillable = [
        'nama_pelanggan',
        'nama_vendor',
        'alamat_vendor',
        'jenis_po',
        'alamat_lastmile',
        'kapasitas_sebelumnya',
        'kapasitas_po',
        'payment_po',
        'payment_vendor',
        'rfs_po',
        'kontrak_po',
        'monthly_po',
        'otc_po',
        'otc_vendor',
        'status',
        'status_po',
        'upload_kesanggupan',
        'upload_po',
        'keterangan',
    ];

    protected $casts = [
        'upload_kesanggupan' => 'array',
        'upload_po' => 'array',
    ];
}
