<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class MetroFollowUpLog extends Model
{
    protected $fillable = [
        'metro_follow_up_reminder_id',
        'action_type',
        'user_name',
        'notes',
        'recipients',
    ];

    public function reminder(): BelongsTo
    {
        return $this->belongsTo(MetroFollowUpReminder::class, 'metro_follow_up_reminder_id');
    }

    public function getActionLabelAttribute(): string
    {
        return match ($this->action_type) {
            'notification_sent' => 'Pengingat WA Terkirim',
            'followed_up'       => 'Follow Up / Update Customer',
            'closed'            => 'Gangguan Ditutup (Closed)',
            'reopened'          => 'Gangguan Dibuka Kembali',
            'note_added'        => 'Catatan Tambahan',
            default             => ucfirst(str_replace('_', ' ', $this->action_type)),
        };
    }

    public function getActionColorAttribute(): string
    {
        return match ($this->action_type) {
            'notification_sent' => 'warning',
            'followed_up'       => 'success',
            'closed'            => 'danger',
            'reopened'          => 'info',
            'note_added'        => 'gray',
            default             => 'primary',
        };
    }
}

