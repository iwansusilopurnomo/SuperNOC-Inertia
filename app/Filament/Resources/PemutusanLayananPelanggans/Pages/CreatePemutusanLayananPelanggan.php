<?php

namespace App\Filament\Resources\PemutusanLayananPelanggans\Pages;

use App\Filament\Resources\PemutusanLayananPelanggans\PemutusanLayananPelangganResource;
use App\Models\PemutusanLayananPelanggan;
use Carbon\Carbon;
use Filament\Resources\Pages\CreateRecord;

class CreatePemutusanLayananPelanggan extends CreateRecord
{
    protected static string $resource = PemutusanLayananPelangganResource::class;

    protected function getRedirectUrl(): string
    {
        return $this->getResource()::getUrl('index');
    }

    protected function mutateFormDataBeforeCreate(array $data): array
    {
        $now = Carbon::now();

        $romawiMap = [1 => 'I', 2 => 'II', 3 => 'III', 4 => 'IV', 5 => 'V', 6 => 'VI', 7 => 'VII', 8 => 'VIII', 9 => 'IX', 10 => 'X', 11 => 'XI', 12 => 'XII'];

        // use next auto-increment id (max id + 1) so stored numeric part equals record id
        $nextSeq = (PemutusanLayananPelanggan::max('id') ?? 0) + 1;
        $nextNumber = str_pad($nextSeq, 3, '0', STR_PAD_LEFT);
        $bulanRomawi = $romawiMap[$now->month];

        $data['no_surat'] = "{$nextNumber}/SPL-GMDP/{$bulanRomawi}/{$now->year}";
        $data['tanggal_surat'] = $data['tanggal_surat'] ?? $now->toDateString();
        $data['hal'] = $data['hal'] ?? 'Permohonan Pemutusan Layanan';
        $data['tempat_surat'] = $data['tempat_surat'] ?? 'Sukoharjo';

        return $data;
    }
}
