<?php

namespace App\Filament\Resources\OrderBarangs\Pages;

use App\Filament\Resources\OrderBarangs\OrderBarangResource;
use Filament\Resources\Pages\ListRecords;

class ListOrderBarangs extends ListRecords
{
    protected static string $resource = OrderBarangResource::class;

    protected static ?string $title = 'Daftar Permintaan / Order Barang';
}

