<?php

namespace App\Console\Commands;

use App\Models\CalendarEvent;
use Illuminate\Console\Command;
use Illuminate\Support\Carbon;

class SendCalendarEventReminders extends Command
{
    protected $signature = 'calendar:send-reminders';

    protected $description = 'Kirim notifikasi WhatsApp 5 menit sebelum jadwal event kalender';

    public function handle(): int
    {
        $tz = 'Asia/Jakarta';
        $now = Carbon::now($tz);

        $events = CalendarEvent::query()
            ->where('send_wa_reminder', true)
            ->whereNull('reminder_sent_at')
            ->whereNotNull('event_time')
            ->whereNotNull('wa_recipients')
            ->whereBetween('event_date', [
                $now->copy()->subDay()->toDateString(),
                $now->copy()->addDay()->toDateString(),
            ])
            ->get();

        $sentCount = 0;

        foreach ($events as $event) {
            if (! $event->event_date || ! $event->event_time) {
                continue;
            }

            $eventAt = Carbon::createFromFormat(
                'Y-m-d H:i',
                $event->event_date->format('Y-m-d') . ' ' . $event->event_time,
                $tz
            );

            $remindAt = $eventAt->copy()->subMinutes(5);
            $windowEnd = $eventAt->copy()->addMinutes(5);

            if ($now->between($remindAt, $windowEnd)) {
                if ($event->sendReminderNotification()) {
                    $sentCount++;
                    $this->info("Reminder terkirim: {$event->title}");
                }
            }
        }

        $this->info("Selesai. {$sentCount} reminder terkirim.");

        return self::SUCCESS;
    }
}
