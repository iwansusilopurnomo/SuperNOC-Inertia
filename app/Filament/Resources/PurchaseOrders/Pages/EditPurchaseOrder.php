<?php

namespace App\Filament\Resources\PurchaseOrders\Pages;

use App\Filament\Resources\PurchaseOrders\PurchaseOrderResource;
use Filament\Actions\DeleteAction;
use Filament\Resources\Pages\EditRecord;

class EditPurchaseOrder extends EditRecord
{
    protected static string $resource = PurchaseOrderResource::class;

    protected function getHeaderActions(): array
    {
        return [
            DeleteAction::make(),
        ];
    }

    protected function mutateFormDataBeforeFill(array $data): array
    {
        $data['rfs_mode'] = (($data['rfs_po'] ?? null) === 'ASAP') ? 'asap' : 'tanggal';
        $data['rfs_date'] = (($data['rfs_po'] ?? null) && ($data['rfs_po'] !== 'ASAP')) ? $data['rfs_po'] : null;

        if (filled($data['monthly_po'] ?? null)) {
            $numeric = preg_replace('/\D/', '', (string) $data['monthly_po']);
            $data['monthly_po'] = $numeric === '' ? null : number_format((int) $numeric, 0, ',', '.');
        }

        return $data;
    }

    protected function getRedirectUrl(): string
    {
        return $this->getResource()::getUrl('index');
    }
}
