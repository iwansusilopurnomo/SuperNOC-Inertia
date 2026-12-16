<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class WhatsappMessage extends Model
{
    protected $fillable = [
        'event',
        'device_id',
        'from',
        'body',
        'payload',
    ];

    protected $casts = [
        'payload' => 'array',
    ];

    protected $table = 'whatsapp_messages';
}
