<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;

class DaftarAktivasiClient extends Model
{
    protected static function boot()
    {
        parent::boot();

        static::creating(function ($model) {
            $model->slug = static::generateUniqueSlug($model->nama_pelanggan);
        });

        static::updating(function ($model) {
            if ($model->isDirty('nama_pelanggan')) {
                $model->slug = static::generateUniqueSlug($model->nama_pelanggan, $model->id);
            }
        });
    }

    /**
     * Generate slug unik dari nama pelanggan.
     * Jika sudah ada slug yang sama, tambahkan suffix angka (-1, -2, dst).
     */
    protected static function generateUniqueSlug(?string $namaPelanggan, ?int $ignoreId = null): string
    {
        $baseSlug = Str::slug($namaPelanggan);

        if ($baseSlug === '') {
            $baseSlug = 'client';
        }

        $slug = $baseSlug;
        $counter = 1;

        while (
            static::where('slug', $slug)
                ->when($ignoreId, fn ($query) => $query->where('id', '!=', $ignoreId))
                ->exists()
        ) {
            $slug = "{$baseSlug}-{$counter}";
            $counter++;
        }

        return $slug;
    }

    public function getRouteKeyName(): string
    {
        return 'slug';
    }

    protected $fillable = [
        'slug',
        'nama_pelanggan',
        'nama_layanan',
        'kapasitas_layanan',
        'vlan_id',
        'nama_metro',
        'site_metro',
        'kapasitas_metro',
        'use_firewall_drop_port_scan',
        'screenshot_drop_port_scan',
        'use_mac_telnet_config',
        'screenshot_mac_telnet',
        'use_ip_service',
        'ip_service',
        'screenshot_ip_service',
        'use_backup_router',
        'screenshot_backup_router',
        'use_port_knocking',
        'screenshot_port_knocking',
        'port_knocking',
        'use_romon',
        'router_gateway_romon',
        'password_romon',
        'username_router',
        'password_router',
        'username_mrtg',
        'password_mrtg',
        'screenshot_the_dude',
        'screenshot_mrtg',
        'screenshot_monitoring',
        'activation_date',
        'keterangan_lainnya',
    ];

    protected $casts = [
        'use_firewall_drop_port_scan' => 'boolean',
        'use_mac_telnet_config'       => 'boolean',
        'use_ip_service'              => 'boolean',
        'use_backup_router'           => 'boolean',
        'use_port_knocking'           => 'boolean',
        'use_romon'                   => 'boolean',
        'activation_date'             => 'datetime',
    ];
}