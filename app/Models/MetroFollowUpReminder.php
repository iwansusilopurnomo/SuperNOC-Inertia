<?php

namespace App\Models;

use App\Services\GoWAClient;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Facades\URL;

class MetroFollowUpReminder extends Model
{
    protected $attributes = [
        'status'             => 'open',
        'is_followed_up'     => false,
        'interval_minutes'   => 30,
        'notification_count' => 0,
    ];

    protected $fillable = [
        'nama_pelanggan',
        'nama_metro',
        'id_metro',
        'site_metro',
        'nomor_tiket',
        'deskripsi_kendala',
        'status',
        'is_followed_up',
        'last_follow_up_at',
        'last_follow_up_by',
        'last_follow_up_note',
        'last_notified_at',
        'next_reminder_at',
        'notification_count',
        'wa_recipients',
        'interval_minutes',
        'started_at',
        'closed_at',
        'closed_by',
        'closing_notes',
        'activity_log_id',
        'created_by',
    ];

    protected $casts = [
        'is_followed_up'     => 'boolean',
        'last_follow_up_at'  => 'datetime',
        'last_notified_at'   => 'datetime',
        'next_reminder_at'   => 'datetime',
        'started_at'         => 'datetime',
        'closed_at'          => 'datetime',
        'interval_minutes'   => 'integer',
        'notification_count' => 'integer',
    ];

    protected static function booted(): void
    {
        static::creating(function (self $reminder) {
            if (empty($reminder->started_at)) {
                $reminder->started_at = now();
            }

            if (empty($reminder->wa_recipients)) {
                $reminder->wa_recipients = config('services.gowa.metro_reminder_recipients')
                    ?: '+62 812-7272-7953, +62 838-0634-7718, +62 895-0944-1945, +62 856-4311-1309';
            }

            if (empty($reminder->interval_minutes)) {
                $reminder->interval_minutes = 30;
            }

            if (empty($reminder->next_reminder_at)) {
                $reminder->next_reminder_at = now();
            }

            if (empty($reminder->status)) {
                $reminder->status = 'open';
            }

            // Otomatis input tiket gangguan di ActivityLogs jika belum ditautkan
            if (empty($reminder->activity_log_id)) {
                $userName = $reminder->created_by ?: (auth()->check() ? auth()->user()->name : 'NOC');
                $activityLog = ActivityLogs::create([
                    'nama_pelanggan'    => $reminder->nama_pelanggan,
                    'issue_category'    => 'Metro-E',
                    'issue_description' => $reminder->deskripsi_kendala ?: 'Gangguan Link Metro',
                    'time_start'        => $reminder->started_at ?: now(),
                    'status_report'     => 'Open',
                    'type'              => 'internal',
                    'nama_metro'        => $reminder->nama_metro,
                    'site_metro'        => $reminder->site_metro,
                    'nomor_ticket'      => $reminder->nomor_tiket,
                    'nama_noc'          => array_values(array_filter([$userName])),
                    'has_change'        => false,
                ]);

                $reminder->activity_log_id = $activityLog->id;
            }
        });

        static::saved(function (self $reminder) {
            if ($reminder->activity_log_id && $reminder->activityLog) {
                $updateData = [];

                if ($reminder->wasChanged('nama_pelanggan')) {
                    $updateData['nama_pelanggan'] = $reminder->nama_pelanggan;
                }
                if ($reminder->wasChanged('nama_metro')) {
                    $updateData['nama_metro'] = $reminder->nama_metro;
                }
                if ($reminder->wasChanged('site_metro')) {
                    $updateData['site_metro'] = $reminder->site_metro;
                }
                if ($reminder->wasChanged('nomor_tiket')) {
                    $updateData['nomor_ticket'] = $reminder->nomor_tiket;
                }
                if ($reminder->wasChanged('deskripsi_kendala')) {
                    $updateData['issue_description'] = $reminder->deskripsi_kendala;
                }
                if ($reminder->wasChanged('started_at')) {
                    $updateData['time_start'] = $reminder->started_at;
                }

                if (! empty($updateData)) {
                    $reminder->activityLog->update($updateData);
                }
            }
        });
    }

    public function logs(): HasMany
    {
        return $this->hasMany(MetroFollowUpLog::class, 'metro_follow_up_reminder_id')->latest();
    }

    public function activityLog(): BelongsTo
    {
        return $this->belongsTo(ActivityLogs::class, 'activity_log_id');
    }

    public function isOpen(): bool
    {
        return strtolower($this->status) === 'open';
    }

    public function isClosed(): bool
    {
        return strtolower($this->status) === 'closed';
    }

    /**
     * Hitung durasi gangguan berjalan atau durasi total jika sudah closed.
     */
    public function getDurationStringAttribute(): string
    {
        $start = $this->started_at ?: $this->created_at ?: now();
        $end = $this->isClosed() && $this->closed_at ? $this->closed_at : now();

        $diff = $start->diff($end);

        $parts = [];
        if ($diff->d > 0) {
            $parts[] = "{$diff->d} hari";
        }
        if ($diff->h > 0) {
            $parts[] = "{$diff->h} jam";
        }
        $parts[] = "{$diff->i} menit";

        return implode(' ', $parts);
    }

    public function getSignedFollowUpUrl(int $hours = 72): string
    {
        return URL::temporarySignedRoute(
            'metro-reminder.follow-up',
            now()->addHours($hours),
            ['record' => $this->id]
        );
    }

    public function getSignedCloseUrl(int $hours = 72): string
    {
        return URL::temporarySignedRoute(
            'metro-reminder.close',
            now()->addHours($hours),
            ['record' => $this->id]
        );
    }

    public function getSignedViewUrl(int $hours = 72): string
    {
        return URL::temporarySignedRoute(
            'metro-reminder.view',
            now()->addHours($hours),
            ['record' => $this->id]
        );
    }

    /**
     * Kirim notifikasi WhatsApp via GoWA dengan metode signed link (mirip approval kunjungan DC).
     */
    public function sendWhatsAppNotification(): bool
    {
        $recipients = $this->wa_recipients ?: config('services.gowa.metro_reminder_recipients');
        if (empty($recipients)) {
            return false;
        }

        $followUpUrl = $this->getSignedFollowUpUrl(72);
        $closeUrl = $this->getSignedCloseUrl(72);
        $viewUrl = $this->getSignedViewUrl(72);

        $statusFU = $this->is_followed_up ? '✅ SUDAH DI-FU' : '⚠️ BELUM DI-FU (Perlu Tindakan)';
        $fuNote = filled($this->last_follow_up_note) ? $this->last_follow_up_note : 'Belum ada catatan update';
        $waktuMulai = $this->started_at ? $this->started_at->format('d/m/Y H:i') : now()->format('d/m/Y H:i');
        $durasi = $this->duration_string;
        $counter = $this->notification_count + 1;

        $message = sprintf(
            "🚨 *REMINDER FOLLOW UP GANGGUAN METRO (#%d)* 🚨\n\n" .
            "⏱️ *Interval Reminder:* Setiap %d Menit\n" .
            "🏢 *Pelanggan:* %s\n" .
            "🌐 *Vendor Metro:* %s\n" .
            "🆔 *ID Metro / Circuit:* %s\n" .
            "📍 *Site / Lokasi:* %s\n" .
            "🎫 *No. Tiket:* %s\n" .
            "⚠️ *Kendala:* %s\n\n" .
            "🕒 *Mulai Gangguan:* %s (Durasi: %s)\n" .
            "📊 *Status FU Interval Ini:* %s\n" .
            "📝 *Update Terakhir:* %s\n\n" .
            "Silakan gunakan link berikut untuk update / close tiket:\n\n" .
            "1️⃣ *TANDAI SUDAH FU / KIRIM UPDATE:*\n%s\n\n" .
            "2️⃣ *CLOSE GANGGUAN (Hentikan Notifikasi WA):*\n%s\n\n" .
            "3️⃣ *LIHAT PROGRESS LENGKAP:*\n%s",
            $this->id,
            $this->interval_minutes ?: 30,
            $this->nama_pelanggan,
            $this->nama_metro,
            $this->id_metro ?: '-',
            $this->site_metro ?: '-',
            $this->nomor_tiket ?: '-',
            $this->deskripsi_kendala ?: '-',
            $waktuMulai,
            $durasi,
            $statusFU,
            $fuNote,
            $followUpUrl,
            $closeUrl,
            $viewUrl
        );

        $sent = GoWAClient::sendText($recipients, $message);

        if ($sent) {
            $this->last_notified_at = now();
            $this->next_reminder_at = now()->addMinutes($this->interval_minutes ?: 30);
            $this->notification_count = ($this->notification_count ?: 0) + 1;
            $this->save();

            $this->logs()->create([
                'action_type' => 'notification_sent',
                'user_name'   => 'Sistem Reminder WA Gateway',
                'notes'       => "Reminder ke-{$this->notification_count} berhasil dikirim ke nomor WhatsApp.",
                'recipients'  => $recipients,
            ]);
        }

        return $sent;
    }

    /**
     * Catat follow up / progress update dari NOC.
     */
    public function recordFollowUp(string $note, ?string $userName = null): void
    {
        $this->is_followed_up = true;
        $this->last_follow_up_at = now();
        $this->last_follow_up_by = $userName ?: (auth()->check() ? auth()->user()->name : 'NOC via Link WA');
        $this->last_follow_up_note = $note;
        $this->save();

        $this->logs()->create([
            'action_type' => 'followed_up',
            'user_name'   => $this->last_follow_up_by,
            'notes'       => $note,
        ]);

        if ($this->activity_log_id && $this->activityLog) {
            $prefix = "[FU " . now()->format('d/m H:i') . "] ";
            $existing = $this->activityLog->action_repair;
            $this->activityLog->update([
                'action_repair' => filled($existing) ? "{$existing}\n{$prefix}{$note}" : "{$prefix}{$note}",
            ]);
        }
    }

    /**
     * Tutup gangguan agar tidak menerima notif lagi.
     */
    public function closeGangguan(?string $closingNotes = null, ?string $userName = null): void
    {
        $this->status = 'closed';
        $this->closed_at = now();
        $this->closed_by = $userName ?: (auth()->check() ? auth()->user()->name : 'NOC via Link WA');
        $this->closing_notes = $closingNotes;
        $this->save();

        $this->logs()->create([
            'action_type' => 'closed',
            'user_name'   => $this->closed_by,
            'notes'       => $closingNotes ?: 'Gangguan telah diselesaikan dan ditutup. Notifikasi reminder dihentikan.',
        ]);

        if ($this->activity_log_id && $this->activityLog) {
            $closingText = $closingNotes ?: 'Gangguan telah diselesaikan dan ditutup.';
            $existingRepair = $this->activityLog->action_repair;
            $finalRepair = filled($existingRepair) 
                ? "{$existingRepair}\n[Closed " . now()->format('d/m H:i') . "] " . $closingText 
                : $closingText;

            $this->activityLog->update([
                'status_report' => 'Closed',
                'time_resolved' => now(),
                'action_repair' => $finalRepair,
            ]);
        }
    }
}
