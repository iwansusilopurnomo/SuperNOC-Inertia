<?php

namespace App\Console\Commands;

use App\Services\ResellerSyncService;
use Illuminate\Console\Command;

class SyncResellersCommand extends Command
{
    protected $signature = 'resellers:sync';

    protected $description = 'Sync data reseller terbaru dari API Invoice GMDP ke database (hapus data lama & ganti hasil sync terbaru)';

    public function handle(ResellerSyncService $syncService): int
    {
        $this->info('Memulai sinkronisasi data reseller dari API Invoice GMDP...');

        $result = $syncService->sync();

        if (! $result['ok']) {
            $this->error($result['error'] ?? 'Sinkronisasi gagal.');
            return self::FAILURE;
        }

        $this->info("Berhasil menyinkronkan {$result['count']} data reseller ke database pada {$result['synced_at']}.");
        return self::SUCCESS;
    }
}
