<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Reseller extends Model
{
    protected $fillable = [
        'code',
        'name',
        'full_name',
        'owner_name',
        'nik',
        'npwp',
        'nib',
        'phone',
        'address',
        'synced_at',
    ];

    protected $casts = [
        'synced_at' => 'datetime',
    ];
}
