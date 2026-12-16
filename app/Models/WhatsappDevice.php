<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class WhatsappDevice extends Model
{
    protected $table = 'whatsapp_devices';

    protected $fillable = [
        'session_id',
        'name',
        'phone',
        'jid',
        'push_name',
        'status',
        'is_default',
        'last_connected_at',
    ];

    protected $casts = [
        'is_default' => 'boolean',
        'last_connected_at' => 'datetime',
    ];
}
