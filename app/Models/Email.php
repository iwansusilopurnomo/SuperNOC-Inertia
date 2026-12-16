<?php

namespace App\Models;

use App\Traits\ActivityLogs;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Email extends Model
{
    use HasFactory, ActivityLogs;

    protected $fillable = [
        'nama_metro',
        'id_metro',
        'nama_pelanggan',
        'daftar_metro_id',
        'email_penerima',
        'cc_email',
        'judul_email',
        'deskripsi_email',
        'signature',
        'lampiran',
        'status',
        'sent_at',
        'user_id',
    ];

    protected $casts = [
        'cc_email' => 'array',
        'lampiran' => 'array',
        'sent_at' => 'datetime',
    ];

    public function daftarMetro(): BelongsTo
    {
        return $this->belongsTo(DaftarMetro::class, 'daftar_metro_id');
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }
}

