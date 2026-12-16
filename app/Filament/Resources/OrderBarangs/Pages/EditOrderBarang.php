<?php

namespace App\Filament\Resources\OrderBarangs\Pages;

use App\Filament\Resources\OrderBarangs\OrderBarangResource;
use Filament\Actions\Action;
use Filament\Actions\DeleteAction;
use Filament\Resources\Pages\EditRecord;

class EditOrderBarang extends EditRecord
{
    protected static string $resource = OrderBarangResource::class;

    protected static ?string $title = 'Ubah Permintaan / Order Barang';

    protected function getHeaderActions(): array
    {
        return [
            Action::make('pdf')
                ->label('Preview & Cetak PDF')
                ->icon('heroicon-o-printer')
                ->color('success')
                ->url(fn () => route('order-barang.preview', $this->record))
                ->openUrlInNewTab(),
            DeleteAction::make(),
        ];
    }

    protected function getRedirectUrl(): string
    {
        return $this->getResource()::getUrl('index');
    }
}

