<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class DataOtbPort extends Model
{
    public const STATUSES = [
        'kosong',
        'terpakai',
        'progress',
        'bad_core',
        'reserved',
    ];

    protected $fillable = [
        'data_o_t_b_id',
        'port_number',
        'deskripsi',
        'status',
        'keterangan',
    ];

    protected $casts = [
        'port_number' => 'integer',
    ];

    public function otb(): BelongsTo
    {
        return $this->belongsTo(DataOTB::class, 'data_o_t_b_id');
    }
}
