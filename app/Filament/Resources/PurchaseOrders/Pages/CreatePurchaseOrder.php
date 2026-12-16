<?php

namespace App\Filament\Resources\PurchaseOrders\Pages;

use App\Filament\Resources\PurchaseOrders\PurchaseOrderResource;
use App\Models\DaftarAktivasiClient;
use Filament\Resources\Pages\CreateRecord;

class CreatePurchaseOrder extends CreateRecord
{
    protected static string $resource = PurchaseOrderResource::class;

    protected function getRedirectUrl(): string
    {
        return $this->getResource()::getUrl('index');
    }

    protected function afterCreate(): void
    {
        DaftarAktivasiClient::create([
            'nama_pelanggan' => $this->record->nama_pelanggan,
            'nama_layanan' => $this->record->jenis_po ?? '-',
            'kapasitas_layanan' => $this->record->kapasitas_po ?? '-',
            'vlan_id' => '-',
        ]);
    }
}
