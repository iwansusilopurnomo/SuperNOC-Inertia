<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class DataOTB extends Model
{
    protected $casts = [
        'nama_rack' => 'array',
    ];

    protected $fillable = [
        'nama_rack',
        'nama_otb',
        'kapasitas_otb',
        'terpakai_otb',
        'sisa_otb',
        'kabel_otb',
        'lokasi_otb',
        'vendor_perangkat',
        'jenis_perangkat',
        'tipe_perangkat',
        'sn_perangkat',
        'tanggal_perangkat',
    ];

    protected static function booted()
    {
        static::saving(function ($otb) {
            $otb->sisa_otb = max(0, (int) $otb->kapasitas_otb - (int) $otb->terpakai_otb);
        });
    }

    public function dataInterkoneksis()
    {
        return $this->hasMany(DataInterkoneksi::class, 'tujuan_interkoneksi');
    }

    public function ports()
    {
        return $this->hasMany(DataOtbPort::class, 'data_o_t_b_id');
    }

    public function recalculateUsage(): void
    {
        $usedNumbers = collect();

        foreach ($this->ports()->where('status', '!=', 'kosong')->pluck('port_number') as $num) {
            $usedNumbers->push((int) $num);
        }

        $interkoneksis = $this->dataInterkoneksis()->get(['port_otb', 'port_mmr']);
        foreach ($interkoneksis as $ikn) {
            $raw = $ikn->port_otb ?: $ikn->port_mmr;
            if ($raw && preg_match('/(\d+)/', $raw, $m)) {
                $usedNumbers->push((int) $m[1]);
            }
        }

        $this->terpakai_otb = $usedNumbers->unique()->count();
        $this->save();
    }
}
