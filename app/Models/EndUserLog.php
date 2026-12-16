<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class EndUserLog extends Model
{
    protected $fillable = [
        'nama_enduser',
        'nama_pop',
        'nama_daerah',
        'kendala_enduser',
        'media_enduser',
        'detail_kendala',
        'time_start',
        'time_resolved',
        'duration',
        'has_change',
        'type',
        'nama_noc',
        'nama_router',
        'ip_router',
        'detail_perubahan',
        'detail_perbaikan',
        'analisa_kendala',
        'status_kendala',
    ];

    protected $casts = [
        'has_change'       => 'boolean',
        'nama_noc'         => 'array',
        'nama_router'      => 'array',
        'ip_router'        => 'array',
        'detail_perubahan' => 'array',
        'time_start'       => 'datetime',
        'time_resolved'    => 'datetime',
    ];

    protected static function booted()
    {
        static::saving(function ($model) {
            if ($model->time_start && $model->time_resolved) {
                $start = \Carbon\Carbon::parse($model->time_start);
                $end = \Carbon\Carbon::parse($model->time_resolved);
                $model->duration = $start->diffInMinutes($end);
            }
        });
    }
}
