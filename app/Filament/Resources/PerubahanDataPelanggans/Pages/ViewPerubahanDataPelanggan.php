<?php

namespace App\Filament\Resources\PerubahanDataPelanggans\Pages;

use App\Filament\Resources\PerubahanDataPelanggans\PerubahanDataPelangganResource;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Infolists\Components\TextEntry;
use Filament\Resources\Pages\ViewRecord;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Illuminate\Support\HtmlString;

class ViewPerubahanDataPelanggan extends ViewRecord
{
    protected static string $resource = PerubahanDataPelangganResource::class;

    protected function getHeaderActions(): array
    {
        return [
            EditAction::make(),
            DeleteAction::make(),
        ];
    }

    protected static function toScalar($value): string
    {
        if (is_array($value)) {
            return implode(', ', array_map(
                fn($v) => is_scalar($v) ? (string) $v : json_encode($v),
                $value
            ));
        }

        return (string) ($value ?? '');
    }

    protected static function safeText(): \Closure
    {
        return fn($state) => is_array($state) ? static::toScalar($state) : $state;
    }

    public function infolist(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make('Data Setelah Perubahan')
                    ->columns(4)
                    ->schema([
                        TextEntry::make('id_pelanggan_baru')->label('ID Pelanggan')->placeholder('-')->formatStateUsing(static::safeText()),
                        TextEntry::make('nama_pelanggan_baru')->label('Nama Pelanggan')->placeholder('-')->formatStateUsing(static::safeText()),
                        TextEntry::make('alamat_pelanggan_baru')->label('Alamat')->placeholder('-')->formatStateUsing(static::safeText()),

                        TextEntry::make('pic_baru')->label('PIC')->placeholder('-')->formatStateUsing(static::safeText()),
                        TextEntry::make('jabatan_baru')->label('Jabatan')->placeholder('-')->formatStateUsing(static::safeText()),
                        TextEntry::make('handphone_baru')->label('Handphone')->placeholder('-')->formatStateUsing(static::safeText()),

                        TextEntry::make('telp_kantor_baru')->label('Telp Kantor')->placeholder('-')->formatStateUsing(static::safeText()),
                        TextEntry::make('ext_baru')->label('Ext')->placeholder('-')->formatStateUsing(static::safeText()),
                        TextEntry::make('email_baru')->label('Email')->placeholder('-')->formatStateUsing(static::safeText()),

                        TextEntry::make('layanan_baru')->label('Jenis Layanan')->placeholder('-')->formatStateUsing(static::safeText()),
                        TextEntry::make('media_baru')->label('Media')->placeholder('-')->formatStateUsing(static::safeText()),
                        TextEntry::make('kecepatan_baru')
                            ->label('Kecepatan')
                            ->formatStateUsing(fn($state) => (
                                ($rec = $this->getRecord()) ?
                                    (($v = ($rec->kecepatan_baru ?? $rec->kecepatan_lama)) ? (preg_replace('/\D/', '', static::toScalar($v)) . ' Mbps') : '-')
                                : '-'
                            )),

                        TextEntry::make('npwp_baru')->label('NPWP')->placeholder('-')->formatStateUsing(static::safeText()),
                        TextEntry::make('alamat_instalasi_baru')->label('Alamat Instalasi')->placeholder('-')->formatStateUsing(static::safeText()),
                        TextEntry::make('biaya_instalasi_baru')
                            ->label('Biaya Installasi')
                            ->formatStateUsing(fn($state) => (
                                ($rec = $this->getRecord()) ?
                                    (($v = ($rec->biaya_instalasi_baru ?? $rec->biaya_instalasi_lama)) ? ('Rp ' . number_format((int) preg_replace('/\D/', '', static::toScalar($v)), 0, ',', '.')) : '-')
                                : '-'
                            )),

                        TextEntry::make('biaya_bulanan_baru')
                            ->label('Biaya Bulanan')
                            ->formatStateUsing(fn($state) => (
                                ($rec = $this->getRecord()) ?
                                    (($v = ($rec->biaya_bulanan_baru ?? $rec->biaya_bulanan_lama)) ? ('Rp ' . number_format((int) preg_replace('/\D/', '', static::toScalar($v)), 0, ',', '.')) : '-')
                                : '-'
                            )),
                    ])->columnSpanFull(),

                Section::make('Lampiran & Status')
                    ->columns(4)
                    ->schema([
                        TextEntry::make('attachments')
                            ->label('Lampiran')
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

                                    return '<div class="flex items-center gap-3 rounded-lg border border-gray-200 bg-gray-50 px-3 py-2">'
                                        . '<a href="' . e($previewUrl) . '" target="_blank" class="inline-flex items-center rounded-full bg-primary-50 px-3 py-1 text-xs font-medium text-primary-700" rel="noopener noreferrer">' . e($name) . '</a>'
                                        . '</div>';
                                })->implode('<br>');

                                return new HtmlString($items);
                            }),

                        TextEntry::make('tanggal_efektif')
                            ->label('Tanggal Efektif')
                            ->getStateUsing(fn($record) => $record->tanggal_efektif ? \Carbon\Carbon::parse($record->tanggal_efektif)->format('d/m/Y') : null)
                            ->placeholder('-'),

                        TextEntry::make('status')
                            ->label('Status')
                            ->formatStateUsing(fn($state) => match (strtolower(static::toScalar($state))) {
                                'pending'  => 'Pending',
                                'progress' => 'Progress',
                                'selesai'  => 'Selesai',
                                'batal'    => 'Batal',
                                default    => '-',
                            })
                            ->badge()
                            ->color(fn($state) => match (strtolower(static::toScalar($state))) {
                                'pending'  => 'warning',
                                'progress' => 'info',
                                'selesai'  => 'success',
                                'batal'    => 'danger',
                                default    => 'gray',
                            }),

                        TextEntry::make('catatan_lain')->label('Catatan')->placeholder('-')->formatStateUsing(static::safeText()),
                    ])->columnSpanFull(),
            ]);
    }
}