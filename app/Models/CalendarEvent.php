<?php

namespace App\Models;

use App\Services\GoWAClient;
use App\Services\WhatsappGatewayService;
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

    /**
     * @return list<string>
     */
    public function normalizedRecipients(): array
    {
        return array_values(array_filter(array_unique(array_map(
            fn ($p) => static::normalizePhone((string) $p),
            (array) ($this->wa_recipients ?? [])
        ))));
    }

    private function categoryEmoji(): string
    {
        return match ($this->category) {
            'Aktivasi' => '🟢',
            'Upgrade' => '⬆️',
            'Downgrade' => '⬇️',
            'Off Layanan' => '🔴',
            'Maintenance' => '🛠️',
            'Meeting' => '👥',
            'Instalasi' => '📡',
            default => '📌',
        };
    }

    public function buildWhatsappMessage(bool $isTest = false): string
    {
        $dateText = $this->event_date
            ? Carbon::parse($this->event_date)->translatedFormat('d F Y')
            : '-';

        $category = $this->category ?: 'Umum';
        $emoji = $this->categoryEmoji();
        $timeText = $this->event_time ? "{$this->event_time} WIB" : '-';

        $header = $isTest
            ? '🧪 *[TEST] REMINDER KALENDER OPERASIONAL* 🧪'
            : '⏰ *REMINDER KALENDER OPERASIONAL* ⏰';

        $lines = [
            $header,
            '',
            "📌 *Event:* {$this->title}",
            "{$emoji} *Kategori:* {$category}",
            "📅 *Tanggal:* {$dateText}",
            "🕒 *Jam:* {$timeText}",
            '⏱️ *Pengingat:* 5 menit sebelum jadwal',
        ];

        if (filled($this->description)) {
            $lines[] = '';
            $lines[] = "📝 *Keterangan:* {$this->description}";
        }

        $lines[] = '';
        $lines[] = $isTest
            ? '📊 *Status:* 🧪 Pesan Uji Coba (Test Reminder)'
            : '📊 *Status:* ⏳ Segera Dimulai (Persiapan Tim)';

        return implode("\n", $lines);
    }

    /**
     * @return array{sent: int, total: int, errors: list<string>}
     */
    public function sendWhatsappNotification(bool $isTest = false): array
    {
        $recipients = $this->normalizedRecipients();
        if ($recipients === []) {
            return ['sent' => 0, 'total' => 0, 'errors' => []];
        }

        $message = $this->buildWhatsappMessage($isTest);
        $sent = 0;
        $errors = [];

        foreach ($recipients as $phone) {
            if (GoWAClient::sendText($phone, $message)) {
                $sent++;
                continue;
            }

            $detail = WhatsappGatewayService::$lastError;
            $errors[] = $detail ? "{$phone}: {$detail}" : $phone;
        }

        if (! $isTest && $sent > 0) {
            $this->forceFill(['reminder_sent_at' => now()])->saveQuietly();
        }

        return [
            'sent' => $sent,
            'total' => count($recipients),
            'errors' => $errors,
        ];
    }

    public function sendReminderNotification(): bool
    {
        return $this->sendWhatsappNotification(false)['sent'] > 0;
    }
}
