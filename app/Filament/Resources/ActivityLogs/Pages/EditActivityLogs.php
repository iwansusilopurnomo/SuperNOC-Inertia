<?php

namespace App\Filament\Resources\ActivityLogs\Pages;

use App\Filament\Resources\ActivityLogs\ActivityLogsResource;
use App\Models\DaftarAktivasiClient;
use Filament\Actions\DeleteAction;
use Filament\Resources\Pages\EditRecord;
use Filament\Notifications\Notification;

class EditActivityLogs extends EditRecord
{
    protected static string $resource = ActivityLogsResource::class;

    protected function getHeaderActions(): array
    {
        return [
            DeleteAction::make(),
        ];
    }

    protected function afterSave(): void
    {
        $activityLog = $this->record;
        
        // Cek apakah issue category adalah "Aktivasi"
        if ($activityLog->issue_category === 'Aktivasi') {
            // Cek apakah sudah ada data aktivasi client dengan nama pelanggan yang sama
            $existingActivation = DaftarAktivasiClient::where('nama_pelanggan', $activityLog->nama_pelanggan)->first();
            
            if (!$existingActivation) {
                // Buat data baru di Daftar Aktivasi Client
                DaftarAktivasiClient::create([
                    'nama_pelanggan' => $activityLog->nama_pelanggan,
                    'nama_layanan' => 'Internet', // Default value, bisa disesuaikan
                    'kapasitas_layanan' => '10 Mbps', // Default value, bisa disesuaikan
                    'vlan_id' => '100', // Default value, bisa disesuaikan
                    'nama_metro' => $activityLog->nama_metro ?? null,
                    'site_metro' => $activityLog->site_metro ?? null,
                    'activation_date' => $activityLog->time_start ?? now(),
                    'keterangan_lainnya' => 'Aktivasi dari Activity Log',
                ]);
                
                // Kirim notifikasi bahwa data berhasil dibuat
                Notification::make()
                    ->title('Data Aktivasi Client Berhasil Dibuat')
                    ->body('Data untuk pelanggan ' . $activityLog->nama_pelanggan . ' telah ditambahkan ke Daftar Aktivasi Client.')
                    ->success()
                    ->send();
            }
        }
    }

    protected function getRedirectUrl(): string
    {
        return $this->getResource()::getUrl('index');
    }
}
