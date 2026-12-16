<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class PerubahanDataPelanggan extends Model
{
    protected $fillable = [
        'nomor_form',
        'reseller_id',
        'id_pelanggan_lama',
        'nama_pelanggan_lama',
        'npwp_lama',
        'alamat_pelanggan_lama',
        'alamat_instalasi_lama',
        'pic_lama',
        'jabatan_lama',
        'telp_kantor_lama',
        'ext_lama',
        'handphone_lama',
        'email_lama',
        'layanan_lama',
        'media_lama',
        'kecepatan_lama',
        'biaya_instalasi_lama',
        'biaya_bulanan_lama',
        'id_pelanggan_baru',
        'nama_pelanggan_baru',
        'npwp_baru',
        'alamat_pelanggan_baru',
        'alamat_instalasi_baru',
        'pic_baru',
        'jabatan_baru',
        'telp_kantor_baru',
        'ext_baru',
        'handphone_baru',
        'email_baru',
        'layanan_baru',
        'media_baru',
        'kecepatan_baru',
        'biaya_instalasi_baru',
        'biaya_bulanan_baru',
        'catatan_lain',
        'tanggal_efektif',
        'created_by',
        'status',
        'attachments',
    ];

    protected $casts = [
        'tanggal_efektif' => 'date',
        'attachments' => 'array',
        'layanan_lama' => 'array',
        'kecepatan_lama' => 'array',
        'biaya_instalasi_lama' => 'array',
        'biaya_bulanan_lama' => 'array',
        'layanan_baru' => 'array',
        'kecepatan_baru' => 'array',
        'biaya_instalasi_baru' => 'array',
        'biaya_bulanan_baru' => 'array',
    ];
}
