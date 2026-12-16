<?php

namespace App\Filament\Resources\OrderBarangs\Tables;

use App\Models\OrderBarang;
use Filament\Actions\Action;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\CreateAction;
use Filament\Actions\DeleteAction;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Notifications\Notification;
use Filament\Tables\Columns\ImageColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;

class OrderBarangsTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->heading('Formulir Permintaan / Order Barang')
            ->description('Daftar permintaan barang dan unduh PDF resmi dengan tanda tangan manual digital')
            ->defaultSort('created_at', 'desc')
            ->paginated([10, 25, 50, 100])
            ->defaultPaginationPageOption(10)
            ->columns([
                TextColumn::make('nomor_surat')
                    ->label('No. Surat')
                    ->badge()
                    ->color('info')
                    ->searchable()
                    ->sortable()
                    ->alignCenter(),

                TextColumn::make('tanggal')
                    ->label('Tanggal')
                    ->date('d M Y')
                    ->alignCenter()
                    ->sortable(),

                TextColumn::make('nama_pembuat')
                    ->label('Pembuat / Penanggung Jawab')
                    ->searchable()
                    ->sortable()
                    ->weight('bold'),

                TextColumn::make('departemen')
                    ->label('Departemen')
                    ->badge()
                    ->color('info')
                    ->sortable()
                    ->alignCenter(),

                TextColumn::make('lokasi')
                    ->label('Lokasi')
                    ->badge()
                    ->color('gray')
                    ->sortable()
                    ->alignCenter(),

                TextColumn::make('status_approval')
                    ->label('Status Approval')
                    ->badge()
                    ->getStateUsing(function (OrderBarang $record): string {
                        $approvals = $record->approval_data ?? [];
                        $total = count($approvals);
                        $done = 0;
                        foreach ($approvals as $a) {
                            if (($a['status'] ?? '') === 'approved') $done++;
                        }
                        if ($record->isFullyApproved()) {
                            return "✓ Disetujui ({$done}/{$total})";
                        }
                        if ($record->isRejected()) {
                            return '✕ Ditolak';
                        }
                        return "⏳ Menunggu ({$done}/{$total})";
                    })
                    ->color(function (OrderBarang $record): string {
                        if ($record->isFullyApproved()) return 'success';
                        if ($record->isRejected()) return 'danger';
                        if ($record->status_approval === 'partially_approved') return 'warning';
                        return 'gray';
                    })
                    ->alignCenter()
                    ->sortable(),

                TextColumn::make('items_summary')
                    ->label('Ringkasan Barang')
                    ->getStateUsing(function (OrderBarang $record): string {
                        $items = is_array($record->items) ? $record->items : [];
                        if (empty($items)) {
                            return '-';
                        }
                        $names = array_filter(array_column($items, 'nama_barang'));
                        $count = count($names);
                        if ($count <= 2) {
                            return implode(', ', $names);
                        }
                        return implode(', ', array_slice($names, 0, 2)) . " (+{$count} item)";
                    })
                    ->wrap(),

                TextColumn::make('grand_total')
                    ->label('Grand Total')
                    ->money('IDR')
                    ->sortable()
                    ->alignRight()
                    ->weight('bold')
                    ->color('warning'),

                ImageColumn::make('tanda_tangan')
                    ->label('TTD Digital')
                    ->height(40)
                    ->width(90)
                    ->alignCenter()
                    ->toggleable(isToggledHiddenByDefault: false),

                TextColumn::make('created_at')
                    ->label('Dibuat')
                    ->dateTime('d/m/Y H:i')
                    ->alignCenter()
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
            ])
            ->headerActions([
                CreateAction::make()
                    ->label('Buat Permintaan Barang')
                    ->icon('heroicon-o-plus')
                    ->color('primary'),
                Action::make('mobile_form')
                    ->label('Form Mobile / Touch')
                    ->icon('heroicon-o-device-phone-mobile')
                    ->color('gray')
                    ->url(route('order-barang.form'))
                    ->openUrlInNewTab(),
            ])
            ->recordActions([
                Action::make('pdf')
                    ->label('Preview & Cetak PDF')
                    ->icon('heroicon-o-printer')
                    ->color('success')
                    ->url(fn (OrderBarang $record) => route('order-barang.preview', $record))
                    ->openUrlInNewTab(),
                Action::make('send_wa_approval')
                    ->label('Kirim Ulang WA')
                    ->icon('heroicon-o-chat-bubble-left-ellipsis')
                    ->color('info')
                    ->requiresConfirmation()
                    ->modalHeading('Kirim Ulang Notifikasi Approval WA')
                    ->modalDescription('Pesan approval beserta tautan signed akan dikirimkan ulang ke nomor WhatsApp PIC terkait.')
                    ->action(function (OrderBarang $record) {
                        $record->sendApprovalWhatsAppNotifications();
                        Notification::make()
                            ->title('Berhasil Terkirim')
                            ->body('Pesan approval telah dikirimkan ulang ke WhatsApp PIC terkait.')
                            ->success()
                            ->send();
                    }),
                Action::make('approve_manual')
                    ->label('Approve Manual')
                    ->icon('heroicon-o-check-circle')
                    ->color('primary')
                    ->visible(fn (OrderBarang $record) => ! $record->isFullyApproved())
                    ->requiresConfirmation()
                    ->modalHeading('Setujui Manual Pengajuan')
                    ->modalDescription('Persetujuan manual ini akan melengkapi persetujuan seluruh PIC sehingga PDF resmi dapat langsung diterbitkan.')
                    ->action(function (OrderBarang $record) {
                        $approvals = $record->approval_data ?? [];
                        foreach ($approvals as &$appr) {
                            $appr['status'] = 'approved';
                            $appr['approved_at'] = now()->toDateTimeString();
                            $appr['notes'] = 'Disetujui manual melalui Panel Admin';
                        }
                        $record->approval_data = $approvals;
                        $record->status_approval = 'approved';
                        $record->approved_at = now();
                        $record->save();

                        Notification::make()
                            ->title('Pengajuan Disetujui')
                            ->body('Persetujuan penuh berhasil dicatat. Berkas PDF resmi kini telah aktif.')
                            ->success()
                            ->send();
                    }),
                EditAction::make(),
                DeleteAction::make(),
            ])
            ->toolbarActions([
                BulkActionGroup::make([
                    DeleteBulkAction::make(),
                ]),
            ]);
    }
}
