<?php

namespace App\Console\Commands;

use App\Models\MetroFollowUpReminder;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Log;

class SendMetroFollowUpReminders extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'metro:send-reminders {--force : Kirim notifikasi tanpa memeriksa interval waktu}';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Kirim reminder follow up gangguan metro ke WhatsApp (GoWA) setiap interval 30 menit';

    /**
     * Execute the console command.
     */
    public function handle(): int
    {
        $force = (bool) $this->option('force');

        $activeReminders = MetroFollowUpReminder::query()
            ->where('status', 'open')
            ->get();

        if ($activeReminders->isEmpty()) {
            $this->info('Tidak ada gangguan metro aktif (status open).');
            return Command::SUCCESS;
        }

        $sentCount = 0;

        foreach ($activeReminders as $reminder) {
            $interval = $reminder->interval_minutes ?: 30;
            $shouldSend = $force
                || is_null($reminder->last_notified_at)
                || $reminder->last_notified_at->lte(now()->subMinutes($interval));

            if (! $shouldSend) {
                continue;
            }

            // Jika interval sebelumnya sudah di-FU, reset status FU untuk siklus baru 30 menit ke depan
            if ($reminder->is_followed_up && $reminder->last_follow_up_at && $reminder->last_follow_up_at->lt(now()->subMinutes($interval))) {
                $reminder->is_followed_up = false;
                $reminder->saveQuietly();
            }

            $this->line("Mengirim reminder WhatsApp untuk [ID: {$reminder->id}] Pelanggan: {$reminder->nama_pelanggan} ({$reminder->nama_metro})...");

            $success = $reminder->sendWhatsAppNotification();

            if ($success) {
                $sentCount++;
                $this->info("✅ Berhasil dikirim ke WA (Reminder ke-{$reminder->notification_count}).");
                Log::info("Metro follow up reminder sent successfully for ID {$reminder->id}");
            } else {
                $this->warn("⚠️ Gagal mengirim WA untuk reminder ID {$reminder->id}. Periksa konfigurasi GoWA / nomor tujuan.");
                Log::warning("Failed to send Metro follow up reminder for ID {$reminder->id}");
            }
        }

        $this->info("Selesai. Total notifikasi terkirim: {$sentCount}");

        return Command::SUCCESS;
    }
}

