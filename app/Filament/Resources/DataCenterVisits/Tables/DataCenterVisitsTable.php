<?php

namespace App\Filament\Resources\DataCenterVisits\Tables;

use App\Models\DataCenterVisit;
use App\Services\GoWAClient;
use Filament\Actions\Action;
use Filament\Actions\ActionGroup;
use Filament\Actions\CreateAction;
use Filament\Actions\DeleteAction;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Actions\ViewAction;
use Filament\Tables\Columns\BadgeColumn;
use Filament\Tables\Columns\TagsColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Support\Facades\URL;

class DataCenterVisitsTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->heading('Data Center Visits')
            ->description('Daftar kunjungan ke data center internal maupun eksternal beserta status dan detailnya.')
            ->defaultSort('tanggal_kunjungan', 'desc')
            ->columns([
                TextColumn::make('type')->label('Tipe')->sortable()
                    ->formatStateUsing(fn ($state) => ucfirst($state)),
                TextColumn::make('nama_perusahaan')->label('Perusahaan')->limit(30),
                TextColumn::make('tujuan_kunjungan')
                    ->label('Tujuan')
                    ->formatStateUsing(fn ($state) => match ($state) {
                        'install' => 'Install Perangkat',
                        'cabut' => 'Cabut Perangkat',
                        'troubleshoot' => 'Troubleshooting',
                        'audit' => 'Audit Rack',
                        'lainnya' => 'Lainnya',
                        default => ucfirst($state ?? '-'),
                    }),
                TextColumn::make('lokasi_datacenter')->label('Lokasi'),
                TagsColumn::make('nama_rack')->label('Rack'),
                TextColumn::make('tanggal_kunjungan')->label('Tanggal')->date('d M Y'),
                TextColumn::make('pic_internal')
                    ->label('PIC Internal')
                    ->getStateUsing(fn ($record) => collect($record->pic_internal ?? [])
                        ->pluck('name')
                        ->filter()
                        ->implode(', ')),
                TextColumn::make('pic_external')
                    ->label('PIC External')
                    ->getStateUsing(fn ($record) => collect($record->pic_external ?? [])
                        ->pluck('name')
                        ->filter()
                        ->implode(', ')),
                BadgeColumn::make('status_kunjungan')
                    ->label('Status')
                    ->formatStateUsing(fn ($state) => ucfirst($state))
                    ->icon(fn (string $state): string => match ($state) {
                    'pending' => 'heroicon-m-clock',
                    'approved' => 'heroicon-m-check-circle',
                    'rejected' => 'heroicon-m-x-mark',
                    default => 'heroicon-m-question-mark-circle',
                    })
                    ->colors([
                        'warning' => 'pending',
                        'success' => 'approved',
                        'danger' => 'rejected',
                    ]),
            ])
            ->filters([
                SelectFilter::make('type')->options(['internal' => 'Internal', 'external' => 'External']),
                SelectFilter::make('status_kunjungan')->options(['pending' => 'Pending', 'rejected' => 'Rejected']),
            ])
            ->headerActions([
                CreateAction::make()
                    ->label('Buat Kunjungan Data Center')
                    ->icon('heroicon-o-plus')
                    ->color('primary'),
            ])
            ->recordActions([
                ViewAction::make(),
                EditAction::make(),
                DeleteAction::make(),
                Action::make('send_whatsapp_approval')
                    ->label('Kirim Approval WA')
                    ->icon('heroicon-o-chat-bubble-left-ellipsis')
                    ->color('success')
                    ->visible(fn (DataCenterVisit $record) => $record->status_kunjungan === 'pending')
                    ->requiresConfirmation()
                    ->modalHeading('Kirim Approval via WhatsApp')
                    ->modalDescription('Pesan WhatsApp berisi link Approve dan Reject akan dikirimkan kepada nomor yang dikonfigurasi.')
                    ->modalSubmitActionLabel('Kirim')
                    ->action(function (DataCenterVisit $record) {
                        $approveUrl = URL::temporarySignedRoute(
                            'data-center-visit.approval',
                            now()->addHours(24),
                            ['record' => $record->id, 'action' => 'approve']
                        );
                        $rejectUrl = URL::temporarySignedRoute(
                            'data-center-visit.approval',
                            now()->addHours(24),
                            ['record' => $record->id, 'action' => 'reject']
                        );

                        $picInternal = collect($record->pic_internal ?? [])
                            ->pluck('name')->filter()->implode(', ') ?: '-';

                        $message = sprintf(
                            "Permintaan Approval Kunjungan Data Center\n\nID: %d\nTipe: %s\nPerusahaan: %s\nTujuan: %s\nLokasi: %s\nTanggal: %s\nPIC Internal: %s\n\nSilakan klik salah satu link berikut:\n\nAPPROVE:\n%s\n\nREJECT:\n%s",
                            $record->id,
                            ucfirst($record->type),
                            $record->nama_perusahaan ?? '-',
                            $record->tujuan_kunjungan ?? '-',
                            $record->lokasi_datacenter ?? '-',
                            optional($record->tanggal_kunjungan)->format('d M Y') ?? '-',
                            $picInternal,
                            $approveUrl,
                            $rejectUrl
                        );

                        $to = config('services.gowa.to');
                        if (empty($to)) {
                            \Filament\Notifications\Notification::make()
                                ->title('Gagal mengirim')
                                ->body('Nomor tujuan WhatsApp (GOWA_TO_NUMBER) belum dikonfigurasi.')
                                ->danger()
                                ->send();
                            return;
                        }

                        $sent = GoWAClient::sendText($to, $message);

                        if ($sent) {
                            \Filament\Notifications\Notification::make()
                                ->title('Berhasil')
                                ->body('Pesan approval telah dikirim ke WhatsApp.')
                                ->success()
                                ->send();
                        } else {
                            \Filament\Notifications\Notification::make()
                                ->title('Gagal mengirim')
                                ->body('Terjadi kesalahan saat mengirim pesan WhatsApp. Periksa log untuk detail.')
                                ->danger()
                                ->send();
                        }
                    }),
                ActionGroup::make([
                    Action::make('pdf_surat_tugas_gmdp')
                        ->label('Surat Tugas GMDP')
                        ->icon('heroicon-o-document-text')
                        ->url(fn ($record) => route('print.surat-tugas-gmdp', $record))
                        ->openUrlInNewTab(),
                    Action::make('pdf_surat_tugas_gmis')
                        ->label('Surat Tugas GMIS')
                        ->icon('heroicon-o-document-text')
                        ->url(fn ($record) => route('print.surat-tugas-gmis', $record))
                        ->openUrlInNewTab(),
                ])->visible(fn (DataCenterVisit $record) => $record->status_kunjungan === 'approved')->label('Cetak PDF')->icon('heroicon-m-printer')->color('info'),
            ])
            ->toolbarActions([
                DeleteBulkAction::make(),
            ]);
    }
}
