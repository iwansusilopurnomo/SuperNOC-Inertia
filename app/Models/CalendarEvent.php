<?php

namespace App\Models;

use App\Services\GoWAClient;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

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

    public const PRESET_CONTACTS = [
        ['label' => 'NOC#1', 'phone' => '6281272727953', 'display' => '+62 812-7272-7953'],
        ['label' => 'NOC#2', 'phone' => '62881082535549', 'display' => '+62 881-0825-35549'],
        ['label' => 'Kukuh', 'phone' => '6283806347718', 'display' => '+62 838-0634-7718'],
        ['label' => 'Palung', 'phone' => '6289509441945', 'display' => '+62 895-0944-1945'],
        ['label' => 'Iwan', 'phone' => '6285643111309', 'display' => '+62 856-4311-1309'],
    ];

    protected $fillable = [
        'title',
        'category',
        'event_date',
        'event_time',
        'description',
        'send_wa_reminder',
        'wa_recipients',
        'reminder_sent_at',
        'created_by',
    ];

    protected $casts = [
        'event_date' => 'date',
        'send_wa_reminder' => 'boolean',
        'wa_recipients' => 'array',
        'reminder_sent_at' => 'datetime',
    ];

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public static function normalizePhone(string $raw): string
    {
        $digits = preg_replace('/\D+/', '', $raw) ?? '';
        if ($digits === '') {
            return '';
        }
        if (str_starts_with($digits, '0')) {
            $digits = '62' . substr($digits, 1);
        }
        return $digits;
    }

    public function sendReminderNotification(): bool
    {
        $recipients = array_values(array_filter(array_map(
            fn ($p) => static::normalizePhone((string) $p),
            (array) ($this->wa_recipients ?? [])
        )));

        if ($recipients === []) {
            return false;
        }

        $dateText = $this->event_date
            ? Carbon::parse($this->event_date)->translatedFormat('d F Y')
            : '-';

        $lines = [
            "⏰ *REMINDER KALENDER OPERASIONAL*",
            "────────────────────",
            "Event     : {$this->title}",
            "Kategori  : " . ($this->category ?: 'Umum'),
            "Tanggal   : {$dateText}",
            "Jam       : " . ($this->event_time ?: '-') . " WIB",
        ];

        if (filled($this->description)) {
            $lines[] = '';
            $lines[] = "Keterangan: {$this->description}";
        }

        $lines[] = '';
        $lines[] = '_Pengingat otomatis 5 menit sebelum jadwal._';

        $sent = GoWAClient::sendText($recipients, implode("\n", $lines));

        if ($sent) {
            $this->forceFill(['reminder_sent_at' => now()])->saveQuietly();
        }

        return (bool) $sent;
    }
}
