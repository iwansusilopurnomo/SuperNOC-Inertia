<?php

namespace App\Filament\Resources\DataCenterVisits\Pages;

use App\Filament\Resources\DataCenterVisits\DataCenterVisitResource;
use Filament\Actions\Action;
use Filament\Actions\DeleteAction;
use Filament\Resources\Pages\EditRecord;

class EditDataCenterVisit extends EditRecord
{
    protected static string $resource = DataCenterVisitResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Action::make('pdf_surat_tugas_gmis')
                ->label('Surat Tugas GMIS')
                ->icon('heroicon-o-document-text')
                ->color('info')
                ->url(fn () => route('print.surat-tugas-gmis', $this->record))
                ->openUrlInNewTab(),
            Action::make('pdf_surat_tugas_gmdp')
                ->label('Surat Tugas GMDP')
                ->icon('heroicon-o-document-text')
                ->color('success')
                ->url(fn () => route('print.surat-tugas-gmdp', $this->record))
                ->openUrlInNewTab(),
            DeleteAction::make(),
        ];
    }

    protected function getRedirectUrl(): string
    {
        return $this->getResource()::getUrl('index');
    }
}
