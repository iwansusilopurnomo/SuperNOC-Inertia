<?php

namespace App\Filament\Resources\PurchaseOrders\Pages;

use App\Filament\Resources\PurchaseOrders\PurchaseOrderResource;
use Carbon\Carbon;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Infolists\Components\TextEntry;
use Filament\Resources\Pages\ViewRecord;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Illuminate\Support\HtmlString;

class ViewPurchaseOrder extends ViewRecord
{
    protected static string $resource = PurchaseOrderResource::class;

    protected static ?string $title = 'Detail Purchase Order';

    protected static ?string $breadcrumb = 'Detail';

    protected function getHeaderActions(): array
    {
        return [
            EditAction::make(),
            DeleteAction::make(),
        ];
    }

    public function infolist(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make('Detail Purchase Order')
                    ->icon('heroicon-o-document-text')
                    ->description('Ringkasan lengkap Purchase Order, biaya, dan lampiran.')
                    ->schema([
                        TextEntry::make('nama_pelanggan')
                            ->label('Nama Pelanggan')
                            ->placeholder('-'),

                        TextEntry::make('nama_vendor')
                            ->label('Nama Vendor')
                            ->placeholder('-'),

                        TextEntry::make('alamat_vendor')
                            ->label('Alamat Vendor')
                            ->placeholder('-'),

                        TextEntry::make('jenis_po')
                            ->label('Jenis PO')
                            ->placeholder('-'),

                        TextEntry::make('alamat_lastmile')
                            ->label('Alamat Lastmile')
                            ->placeholder('-'),

                        TextEntry::make('kapasitas_sebelumnya')
                            ->label('Kapasitas Sebelumnya')
                            ->placeholder('-')
                            ->visible(fn ($record) => !empty($record->kapasitas_sebelumnya)),

                        TextEntry::make('kapasitas_po')
                            ->label(fn ($record) => !empty($record->kapasitas_sebelumnya) ? 'Upgrade Kapasitas' : 'Kapasitas')
                            ->placeholder('-')
                            ->formatStateUsing(fn ($state, $record) => !empty($record->kapasitas_sebelumnya)
                                ? "Upgrade dari {$record->kapasitas_sebelumnya} menjadi {$state}"
                                : $state
                            ),

                        TextEntry::make('payment_vendor')
                            ->label('Payment Vendor')
                            ->placeholder('-'),

                        TextEntry::make('rfs_po')
                            ->label('RFS')
                            ->placeholder('-')
                            ->formatStateUsing(fn ($state) => ($state && $state !== 'ASAP') ? Carbon::parse($state)->format('d/m/Y') : 'ASAP'),

                        TextEntry::make('kontrak_po')
                            ->label('Kontrak (bulan)')
                            ->placeholder('-'),

                        TextEntry::make('status_po')
                            ->label('Status PO')
                            ->badge()
                            ->placeholder('-')
                            ->color(fn ($state) => match ($state) {
                                'Sent'      => 'info',
                                'Pending'   => 'warning',
                                'Rejected'  => 'danger',
                                'Completed' => 'success',
                                'Canceled'  => 'danger',
                                default     => 'gray',
                            })
                            ->formatStateUsing(fn ($state) => match ($state) {
                                'Sent'      => 'Terkirim',
                                'Pending'   => 'Menunggu',
                                'Rejected'  => 'Ditolak',
                                'Completed' => 'Selesai',
                                'Canceled'  => 'Dibatalkan',
                                default     => $state,
                            }),

                        TextEntry::make('monthly_po')
                            ->label('Biaya Monthly')
                            ->placeholder('-')
                            ->formatStateUsing(fn ($state) => ($state === null || $state === '') ? '-' : 'Rp ' . number_format((int) preg_replace('/\D/', '', (string) $state), 0, ',', '.')),

                        TextEntry::make('otc_vendor')
                            ->label('OTC Vendor')
                            ->placeholder('-')
                            ->formatStateUsing(fn ($state) => ($state === null || $state === '') ? '-' : 'Rp ' . number_format((int) preg_replace('/\D/', '', (string) $state), 0, ',', '.')),

                        TextEntry::make('keterangan')
                            ->label('Keterangan')
                            ->placeholder('-')
                            ->columnSpanFull(),

                        TextEntry::make('upload_kesanggupan')
                            ->label('Surat Kesanggupan')
                            ->placeholder('Tidak ada file')
                            ->html()
                            ->formatStateUsing(function ($state) {
                                $raw = $state;

                                if (blank($raw)) {
                                    return 'Tidak ada file';
                                }

                                if (is_string($raw)) {
                                    $decoded = json_decode($raw, true);
                                    $files = is_array($decoded) ? $decoded : [$raw];
                                } elseif (is_array($raw)) {
                                    $files = $raw;
                                } else {
                                    $files = (array) $raw;
                                }

                                $items = collect($files)->map(function ($file) {
                                    if (is_array($file)) {
                                        $path = $file['path'] ?? $file['name'] ?? '';
                                    } else {
                                        $path = (string) $file;
                                    }

                                    $path = ltrim($path, '/');
                                    $name = basename($path);
                                    $downloadUrl = route('attachments.download', ['file' => rawurlencode(base64_encode($path))]);
                                    $previewUrl = route('attachments.preview', ['file' => rawurlencode(base64_encode($path))]);

                                    return '<div class="flex items-center gap-3 rounded-lg border border-gray-200 bg-gray-50 px-3 py-2 dark:border-gray-700 dark:bg-gray-900">'
                                        . '<a href="' . e($previewUrl) . '" target="_blank" class="inline-flex items-center rounded-full bg-primary-50 px-3 py-1 text-xs font-medium text-primary-700 dark:bg-primary-950 dark:text-primary-300" rel="noopener noreferrer">' . e($name) . '</a>'
                                        . '</div>';
                                })->implode('<br>');

                                return new HtmlString($items);
                            })
                            ->columnSpanFull(),


                    ])
                    ->columns(3)
                    ->columnSpanFull(),
            ]);
    }
}
