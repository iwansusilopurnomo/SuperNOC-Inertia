<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Model;

class DataCenterVisit extends Model
{
    protected $fillable = [
        'type',
        'pic_internal',
        'pic_external',
        'nama_perusahaan',
        'upload_ktp',
        'tujuan_kunjungan',
        'lokasi_datacenter',
        'nama_rack',
        'tanggal_kunjungan',
        'catatan_kunjungan',
        'status_kunjungan',
        'pdf_path',
    ];

    protected $casts = [
        'upload_ktp' => 'array',
        'nama_rack' => 'array',
        'tanggal_kunjungan' => 'date',
    ];

    protected function picExternal(): Attribute
    {
        return Attribute::make(
            get: fn ($value) => collect(json_decode($value ?? '[]', true) ?? [])
                ->map(fn ($item) => is_array($item) ? $item : ['name' => $item])
                ->values()
                ->all(),
            set: fn ($value) => json_encode(
                collect($value ?? [])
                    ->map(fn ($item) => is_array($item) ? $item : ['name' => $item])
                    ->values()
                    ->all()
            ),
        );
    }

    protected function picInternal(): Attribute
    {
        return Attribute::make(
            get: fn ($value) => collect(json_decode($value ?? '[]', true) ?? [])
                ->map(fn ($item) => is_array($item) ? $item : ['name' => $item])
                ->values()
                ->all(),
            set: fn ($value) => json_encode(
                collect($value ?? [])
                    ->map(fn ($item) => is_array($item) ? $item : ['name' => $item])
                    ->values()
                    ->all()
            ),
        );
    }

    protected static function booted(): void
    {
        static::saving(function (DataCenterVisit $visit) {
            if ($visit->type === 'internal') {
                $visit->nama_perusahaan = 'PT Global Media Data Prima';
            }
        });

        // Do not auto-send WhatsApp when creating a visit in this workflow
        // The approval will be handled manually via the Filament action that sends WA if needed.

    }
}
