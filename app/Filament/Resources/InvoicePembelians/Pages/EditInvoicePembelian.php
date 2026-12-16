<?php

namespace App\Filament\Resources\InvoicePembelians\Pages;

use App\Filament\Resources\InvoicePembelians\InvoicePembelianResource;
// use Filament\Actions\DeleteAction;
use Filament\Resources\Pages\EditRecord;

class EditInvoicePembelian extends EditRecord
{
    protected static string $resource = InvoicePembelianResource::class;

    protected function getHeaderActions(): array
    {
        return [
            // DeleteAction::make(),
        ];
    }

    protected function getRedirectUrl(): string
    {
        return $this->getResource()::getUrl('index');
    }

    protected function mutateFormDataBeforeFill(array $data): array
    {
        if (empty($data['pakai_ppn']) || $data['pakai_ppn'] === '0') {
            $ppn = (int) preg_replace('/\D/', '', (string) ($data['ppn_pembelian'] ?? 0));
            $data['pakai_ppn'] = $ppn > 0 ? '1' : '0';
        }

        return $data;
    }
}