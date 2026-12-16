<?php

namespace App\Services;

use App\Models\Reseller;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;

class ResellerSyncService
{
    /**
     * Fetch latest resellers from Invoice GMDP API and atomically replace all rows in `resellers` table.
     *
     * @return array{ok: bool, count: int, synced_at: ?string, error: ?string}
     */
    public function sync(): array
    {
        try {
            $response = Http::withHeaders([
                'Authorization' => 'Bearer IRUVaz1x5dUNWbHO4wig0bSmbtVdnpjKWxg1W5iW2k8DbBWeyObzWxsJQtbg2UG1',
            ])
                ->timeout(15)
                ->withoutVerifying()
                ->get('https://invoice.gmdp.net.id/api/private/resellers');

            if (! $response->successful()) {
                return [
                    'ok' => false,
                    'count' => 0,
                    'synced_at' => null,
                    'error' => 'Gagal memuat data dari Invoice GMDP (HTTP ' . $response->status() . '). Data database lama tetap dipertahankan.',
                ];
            }

            $json = $response->json() ?? [];
            $data = $json['data'] ?? [];

            if (! is_array($data) || count($data) === 0) {
                return [
                    'ok' => false,
                    'count' => 0,
                    'synced_at' => null,
                    'error' => 'API Invoice GMDP mengembalikan data kosong. Data database lama tetap dipertahankan.',
                ];
            }

            $now = now();
            $rows = [];

            foreach ($data as $item) {
                $rows[] = [
                    'code' => isset($item['id']) ? (string) $item['id'] : null,
                    'name' => $item['name'] ?? null,
                    'full_name' => $item['full_name'] ?? null,
                    'owner_name' => $item['owner_name'] ?? null,
                    'nik' => $item['nik'] ?? null,
                    'npwp' => $item['npwp'] ?? null,
                    'nib' => $item['nib'] ?? null,
                    'phone' => $item['phone'] ?? null,
                    'address' => $item['address'] ?? null,
                    'synced_at' => $now,
                    'created_at' => $now,
                    'updated_at' => $now,
                ];
            }

            // Atomically wipe old reseller rows and insert the fresh batch
            DB::transaction(function () use ($rows): void {
                Reseller::query()->delete();

                foreach (array_chunk($rows, 200) as $chunk) {
                    Reseller::insert($chunk);
                }
            });

            Cache::forget('reseller_api_v3_clean');

            return [
                'ok' => true,
                'count' => count($rows),
                'synced_at' => $now->toDateTimeString(),
                'error' => null,
            ];
        } catch (\Throwable $e) {
            return [
                'ok' => false,
                'count' => 0,
                'synced_at' => null,
                'error' => 'Tidak dapat terhubung ke API Invoice GMDP: ' . $e->getMessage(),
            ];
        }
    }

    /**
     * Auto-sync if table is empty or last sync is older than 24 hours.
     */
    public function syncIfStale(): ?array
    {
        $lastSync = Reseller::max('synced_at');
        if (! $lastSync) {
            return $this->sync();
        }

        if (Carbon::parse($lastSync)->lt(now()->subDay())) {
            return $this->sync();
        }

        return null;
    }
}
