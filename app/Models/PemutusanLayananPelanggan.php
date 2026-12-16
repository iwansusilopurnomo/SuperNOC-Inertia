<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PemutusanLayananPelanggan extends Model
{
    use HasFactory;

    protected $guarded = ['id'];

    protected $casts = [
        'tanggal_surat' => 'date',
        'tanggal_terminate' => 'date',
    ];

    public function vendorTujuan(): BelongsTo
    {
        return $this->belongsTo(DaftarVendor::class, 'vendor_tujuan_id');
    }

    public function vendorLayanan(): BelongsTo
    {
        return $this->belongsTo(DaftarVendor::class, 'vendor_layanan_id');
    }
}
