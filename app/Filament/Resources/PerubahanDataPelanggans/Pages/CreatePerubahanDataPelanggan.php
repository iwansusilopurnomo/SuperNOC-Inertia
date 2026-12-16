<?php

namespace App\Filament\Resources\PerubahanDataPelanggans\Pages;

use App\Filament\Resources\PerubahanDataPelanggans\PerubahanDataPelangganResource;
use App\Models\PerubahanDataPelanggan;
use Carbon\Carbon;
use Filament\Resources\Pages\CreateRecord;

class CreatePerubahanDataPelanggan extends CreateRecord
{
    protected static string $resource = PerubahanDataPelangganResource::class;

    protected function getRedirectUrl(): string
    {
        return $this->getResource()::getUrl('index');
    }

    protected function mutateFormDataBeforeCreate(array $data): array
    {
        $tanggal = Carbon::now();
        $romanMonths = ['I','II','III','IV','V','VI','VII','VIII','IX','X','XI','XII'];
        $romanMonth = $romanMonths[$tanggal->month - 1];
        $year = $tanggal->year;
        $offset = 79;

        $seq = (PerubahanDataPelanggan::whereYear('created_at', $year)->count() + 1) + $offset;
        $data['nomor_form'] = sprintf('%03d/FPDP-GMDP/%s/%d', $seq, $romanMonth, $year);

        return $data;
    }
}
