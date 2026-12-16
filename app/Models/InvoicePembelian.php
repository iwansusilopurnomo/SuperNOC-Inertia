<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class InvoicePembelian extends Model
{
    protected $fillable = [
        'nama_pelanggan',
        'alamat_pelanggan',
        'npwp_pelanggan',
        'items',
        'total_pembelian',
        'ppn_pembelian',
        'harga_pembelian',
        'tanggal_pembelian',
        'tempo_pembelian',
        'keterangan_pembelian',
        'pakai_ppn',
        'status_pembayaran',
    ];

    protected $casts = [
        'items'              => 'array',
        'total_pembelian'    => 'integer',
        'ppn_pembelian'      => 'integer',
        'harga_pembelian'    => 'integer',
        'tanggal_pembelian'  => 'date',
        'tempo_pembelian'    => 'date',
        'pakai_ppn'          => 'string',
    ];
}