<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\MetroFollowUpReminder;
use App\Models\Reseller;
use App\Models\WhatsappDevice;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Inertia\Inertia;
use Inertia\Response;

class SystemHealthController extends Controller
{
    public function index(): Response
    {
        $now = Carbon::now('Asia/Jakarta');

        $dbStart = microtime(true);
        $dbConnected = true;
        $dbError = null;
        try {
            DB::select('SELECT 1');
        } catch (\Throwable $e) {
            $dbConnected = false;
            $dbError = $e->getMessage();
        }
        $dbLatencyMs = round((microtime(true) - $dbStart) * 1000, 2);

        $connection = (string) config('database.default');
        $dbSizeBytes = null;
        if ($connection === 'sqlite') {
            $sqlitePath = (string) config('database.connections.sqlite.database');
            if ($sqlitePath !== ':memory:' && is_file($sqlitePath)) {
                $dbSizeBytes = filesize($sqlitePath) ?: 0;
            }
        }

        $diskTotal = @disk_total_space(base_path()) ?: null;
        $diskFree = @disk_free_space(base_path()) ?: null;

        $pendingJobs = Schema::hasTable('jobs') ? (int) DB::table('jobs')->count() : 0;
        $failedJobsCount = Schema::hasTable('failed_jobs') ? (int) DB::table('failed_jobs')->count() : 0;
        $failedJobs = Schema::hasTable('failed_jobs')
            ? DB::table('failed_jobs')
                ->orderByDesc('failed_at')
                ->limit(10)
                ->get(['id', 'uuid', 'queue', 'failed_at', 'exception'])
                ->map(fn ($row) => [
                    'id' => $row->id,
                    'uuid' => $row->uuid,
                    'queue' => $row->queue,
                    'failed_at' => $row->failed_at,
                    'summary' => str($row->exception)->before("\n")->limit(200)->toString(),
                ])
                ->all()
            : [];

        $waDevices = Schema::hasTable('whatsapp_devices')
            ? WhatsappDevice::query()
                ->orderByDesc('is_default')
                ->orderBy('name')
                ->get(['id', 'name', 'phone', 'status', 'is_default', 'last_connected_at'])
                ->map(fn (WhatsappDevice $d) => [
                    'id' => $d->id,
                    'name' => $d->name,
                    'phone' => $d->phone,
                    'status' => $d->status,
                    'is_default' => (bool) $d->is_default,
                    'last_connected_at' => $d->last_connected_at?->timezone('Asia/Jakarta')->format('d M Y, H:i') . ($d->last_connected_at ? ' WIB' : ''),
                ])
                ->all()
            : [];

        $lastResellerSync = Schema::hasTable('resellers') ? Reseller::max('synced_at') : null;
        $lastMetroNotified = Schema::hasTable('metro_follow_up_reminders') ? MetroFollowUpReminder::max('last_notified_at') : null;

        $schedulers = [
            [
                'command' => 'metro:send-reminders',
                'schedule' => 'Setiap menit',
                'last_activity' => $lastMetroNotified
                    ? Carbon::parse($lastMetroNotified)->timezone('Asia/Jakarta')->format('d M Y, H:i') . ' WIB'
                    : 'Belum ada aktivitas',
            ],
            [
                'command' => 'calendar:send-reminders',
                'schedule' => 'Setiap menit',
                'last_activity' => 'Aktif (5 mnt sebelum event)',
            ],
            [
                'command' => 'resellers:sync',
                'schedule' => 'Harian pukul 02:00 WIB',
                'last_activity' => $lastResellerSync
                    ? Carbon::parse($lastResellerSync)->timezone('Asia/Jakarta')->format('d M Y, H:i') . ' WIB'
                    : 'Belum pernah sync',
            ],
        ];

        $logEntries = $this->readRecentLogs(storage_path('logs/laravel.log'), 25);
        $migrationCount = Schema::hasTable('migrations') ? (int) DB::table('migrations')->count() : 0;

        return Inertia::render('Admin/SystemHealth', [
            'checkedAt' => $now->format('d M Y, H:i:s') . ' WIB',
            'system' => [
                'php_version' => PHP_VERSION,
                'laravel_version' => app()->version(),
                'app_env' => (string) config('app.env'),
                'app_debug' => (bool) config('app.debug'),
                'timezone' => (string) config('app.timezone'),
                'queue_connection' => (string) config('queue.default'),
                'cache_store' => (string) config('cache.default'),
                'disk_total' => $diskTotal,
                'disk_free' => $diskFree,
            ],
            'database' => [
                'connected' => $dbConnected,
                'error' => $dbError,
                'connection' => $connection,
                'latency_ms' => $dbLatencyMs,
                'size_bytes' => $dbSizeBytes,
                'migrations' => $migrationCount,
            ],
            'queue' => [
                'pending' => $pendingJobs,
                'failed_count' => $failedJobsCount,
                'failed_jobs' => $failedJobs,
            ],
            'waDevices' => $waDevices,
            'schedulers' => $schedulers,
            'logs' => $logEntries,
        ]);
    }

    public function clearCache(): RedirectResponse
    {
        Artisan::call('optimize:clear');

        return back()->with('success', 'Cache aplikasi berhasil dibersihkan.');
    }

    /** @return list<array{timestamp:string,level:string,message:string}> */
    private function readRecentLogs(string $path, int $limit): array
    {
        if (! is_file($path) || ! is_readable($path)) {
            return [];
        }

        $fp = @fopen($path, 'rb');
        if (! $fp) {
            return [];
        }

        $maxBytes = 128 * 1024;
        $size = filesize($path) ?: 0;
        if ($size > $maxBytes) {
            fseek($fp, -$maxBytes, SEEK_END);
        }
        $chunk = stream_get_contents($fp) ?: '';
        fclose($fp);

        $lines = preg_split("/\r\n|\n|\r/", $chunk) ?: [];
        $entries = [];

        foreach ($lines as $line) {
            if (preg_match('/^\[(\d{4}-\d{2}-\d{2} \d{2}:\d{2}:\d{2})\]\s+[\w.-]+\.(\w+):\s*(.+)$/', $line, $m)) {
                $entries[] = [
                    'timestamp' => $m[1],
                    'level' => strtoupper($m[2]),
                    'message' => mb_substr(trim($m[3]), 0, 320),
                ];
            }
        }

        return array_slice(array_reverse($entries), 0, $limit);
    }
}
