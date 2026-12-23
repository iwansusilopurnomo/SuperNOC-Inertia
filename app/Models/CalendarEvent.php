<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class CalendarEvent extends Model
{
    public const CATEGORIES = [
        'Umum',
        'Aktivasi',
        'Upgrade',
        'Downgrade',
        'Off Layanan',
        'Maintenance',
        'Meeting',
        'Instalasi',
        'Lainnya',
    ];

    protected $fillable = [
        'title',
        'category',
        'event_date',
        'event_time',
        'description',
        'created_by',
    ];

    protected $casts = [
        'event_date' => 'date',
    ];

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }
}
