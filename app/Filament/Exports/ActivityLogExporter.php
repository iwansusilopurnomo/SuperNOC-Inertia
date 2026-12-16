<?php

namespace App\Filament\Exports;

use App\Models\ActivityLogs;
use Filament\Actions\Exports\ExportColumn;
use Filament\Actions\Exports\Exporter;
use Filament\Actions\Exports\Models\Export;
// use Illuminate\Support\Number;

class ActivityLogExporter extends Exporter
{
    protected static ?string $model = ActivityLogs::class;

    public static function getSelectAllColumnsActionLabel(): string
    {
        return 'Pilih Semua';
    }
    
    public static function getDeselectAllColumnsActionLabel(): string
    {
        return 'Hapus Semua Pilihan';
    }
    public static function getColumns(): array
    {
        return [
            ExportColumn::make('nama_pelanggan')
                ->label('Pelanggan'),
            ExportColumn::make('issue_category')
                ->label('Kategori'),
            ExportColumn::make('issue_description')
                ->label('Deskripsi'),
            ExportColumn::make('action_repair')
                ->label('Tindakan Perbaikan'),
                ExportColumn::make('analysis')
                ->label('Analisis'),
            ExportColumn::make('time_start')
                ->label('Waktu Mulai'),
            ExportColumn::make('time_resolved')
                ->label('Waktu Selesai'),
            ExportColumn::make('duration')
                ->label('Durasi (Menit)'),
            ExportColumn::make('rfo_sent_at')
                ->label('Waktu RFO Vendor Dikirim'),
            ExportColumn::make('nama_router')
                ->label('Nama Router'),
            ExportColumn::make('ip_router')
                ->label('IP Router'),
            ExportColumn::make('detail_perubahan')
                ->label('Detail Perubahan'),
            ExportColumn::make('nama_noc')
                ->label('Nama NOC'),
            ExportColumn::make('nama_metro')
                ->label('Nama Metro'),
            ExportColumn::make('site_metro')
                ->label('Site Metro'),
            ExportColumn::make('nomor_ticket')
                ->label('Nomor Ticket'),
            ExportColumn::make('status_report')
                ->label('Status'),
        ];
    }

    public static function getCompletedNotificationBody(Export $export): string
    {
        $body = 'Ekspor catatan aktivitas telah selesai dan ' . number_format($export->successful_rows) . ' baris berhasil diekspor.';

        if ($failedRowsCount = $export->getFailedRowsCount()) {
            $body .= ' ' . number_format($failedRowsCount) . ' baris gagal diekspor.';
        }

        return $body;
    }
}