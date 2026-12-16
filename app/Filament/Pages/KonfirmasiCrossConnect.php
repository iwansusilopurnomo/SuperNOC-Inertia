<?php

namespace App\Filament\Pages;

use BackedEnum;
use Filament\Actions\Action;
use Filament\Forms\Components\Checkbox;
use Filament\Forms\Components\CheckboxList;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;

/**
 * @property-read Schema $form
 */
class KonfirmasiCrossConnect extends Page
{
    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedDocumentCheck;

    public static function getNavigationGroup(): ?string
    {
        return 'Data Center';
    }

    protected static ?string $navigationLabel = 'Konfirmasi Cross Connect';

    protected static ?int $navigationSort = 7;

    protected static ?string $title = 'Isi PDF Konfirmasi Cross Connect';

    protected static ?string $slug = 'konfirmasi-cross-connect';

    protected string $view = 'filament.pages.konfirmasi-cross-connect';

    /**
     * @var array<string, mixed>|null
     */
    public ?array $data = [];

    public function mount(): void
    {
        $this->form->fill($this->getDefaultFormData());
    }

    /**
     * @return array<string, mixed>
     */
    protected function getDefaultFormData(): array
    {
        return [
            'penyedia_nama' => '',
            'penyedia_jabatan' => '',
            'penyedia_perusahaan' => '',
            'penyedia_alamat' => '',
            'penyedia_telepon' => '',
            'penyedia_fax' => '',
            'penyedia_email' => '',
            'penyedia_penanggung_jawab' => false,

            'pelanggan_nama' => '',
            'pelanggan_jabatan' => '',
            'pelanggan_perusahaan' => '',
            'pelanggan_alamat' => '',
            'pelanggan_telepon' => '',
            'pelanggan_fax' => '',
            'pelanggan_email' => '',
            'pelanggan_penanggung_jawab' => false,

            'jenis_cross_connect' => [],
            'kecepatan_nilai' => '',
            'kecepatan_satuan' => 'Gbps',
            'lokasi_instalasi' => [],
            'mmr_switch_otb' => '',
            'rack_switch_otb_port' => '',
            'tanggal_pelaksanaan' => '',
            'keterangan' => '',

            'ttd_pelanggan_nama' => '',
            'ttd_pelanggan_jabatan' => '',
            'ttd_penyedia_nama' => '',
            'ttd_penyedia_jabatan' => '',

            'font_size' => 8.5,
            'ttd_scale' => 100,
            'offset_x' => 0,
            'offset_y' => 0,
            'page_number' => 1,
            'cover_speed_unit' => true,
        ];
    }

    public function form(Schema $schema): Schema
    {
        return $schema
            ->statePath('data')
            ->components([
                Section::make('Penyedia Layanan (Services Provider)')
                    ->description('Kosongkan jika bagian ini sudah terisi pada PDF yang Anda lampirkan.')
                    ->icon('heroicon-o-building-office')
                    ->columns(2)
                    ->schema([
                        TextInput::make('penyedia_nama')
                            ->label('Nama / Name')
                            ->placeholder('Kosongkan jika sudah terisi di PDF'),

                        TextInput::make('penyedia_jabatan')
                            ->label('Jabatan / Title')
                            ->placeholder('Jabatan PIC'),

                        TextInput::make('penyedia_perusahaan')
                            ->label('Perusahaan / Company')
                            ->placeholder('Nama perusahaan')
                            ->columnSpanFull(),

                        Textarea::make('penyedia_alamat')
                            ->label('Alamat / Address')
                            ->rows(2)
                            ->placeholder('Alamat perusahaan')
                            ->columnSpanFull(),

                        TextInput::make('penyedia_telepon')
                            ->label('Telepon / Phone')
                            ->prefix('(62-21)')
                            ->placeholder('Nomor telepon (tanpa 021)'),

                        TextInput::make('penyedia_fax')
                            ->label('Fax')
                            ->prefix('(62-21)')
                            ->placeholder('Nomor fax (tanpa 021)'),

                        TextInput::make('penyedia_email')
                            ->label('E-mail')
                            ->placeholder('email@perusahaan.co.id')
                            ->columnSpanFull(),

                        Checkbox::make('penyedia_penanggung_jawab')
                            ->label('Penanggung Jawab Pembayaran Cross Connect (Responsible of Payment)')
                            ->columnSpanFull(),
                    ]),

                Section::make("Pelanggan Penyedia Layanan (Services Provider Client's)")
                    ->description('Kosongkan jika bagian ini sudah terisi pada PDF yang Anda lampirkan.')
                    ->icon('heroicon-o-user-group')
                    ->columns(2)
                    ->schema([
                        TextInput::make('pelanggan_nama')
                            ->label('Nama / Name')
                            ->placeholder('Kosongkan jika sudah terisi di PDF'),

                        TextInput::make('pelanggan_jabatan')
                            ->label('Jabatan / Title')
                            ->placeholder('Jabatan PIC'),

                        TextInput::make('pelanggan_perusahaan')
                            ->label('Perusahaan / Company')
                            ->placeholder('Nama perusahaan pelanggan')
                            ->columnSpanFull(),

                        Textarea::make('pelanggan_alamat')
                            ->label('Alamat / Address')
                            ->rows(2)
                            ->placeholder('Alamat perusahaan pelanggan')
                            ->columnSpanFull(),

                        TextInput::make('pelanggan_telepon')
                            ->label('Telepon / Phone')
                            ->prefix('(62-21)')
                            ->placeholder('Nomor telepon (tanpa 021)'),

                        TextInput::make('pelanggan_fax')
                            ->label('Fax')
                            ->prefix('(62-21)')
                            ->placeholder('Nomor fax (tanpa 021)'),

                        TextInput::make('pelanggan_email')
                            ->label('E-mail')
                            ->placeholder('email@pelanggan.co.id')
                            ->columnSpanFull(),

                        Checkbox::make('pelanggan_penanggung_jawab')
                            ->label('Penanggung Jawab Pembayaran Cross Connect (Responsible of Payment)')
                            ->columnSpanFull(),
                    ]),

                Section::make('Data Teknis (Technical Data)')
                    ->description('Isi bagian yang masih kosong pada PDF lampiran.')
                    ->icon('heroicon-o-cpu-chip')
                    ->columns(2)
                    ->schema([
                        CheckboxList::make('jenis_cross_connect')
                            ->label('Jenis Cross Connect / Cross Connect Type')
                            ->options([
                                'UTP' => 'UTP',
                                'FIBER' => 'FIBER',
                            ])
                            ->columns(2)
                            ->columnSpanFull(),

                        TextInput::make('kecepatan_nilai')
                            ->label('Kecepatan / Speed')
                            ->placeholder('Contoh: 10'),

                        Select::make('kecepatan_satuan')
                            ->label('Satuan Kecepatan')
                            ->options([
                                'Mbps' => 'Mbps',
                                'Gbps' => 'Gbps',
                            ])
                            ->default('Gbps'),

                        CheckboxList::make('lokasi_instalasi')
                            ->label('Lokasi Instalasi / Area of Installation')
                            ->options([
                                'IDC CYBER' => 'IDC CYBER',
                                'IDC Duren 3' => 'IDC Duren 3',
                                'IDC#7' => 'IDC#7',
                            ])
                            ->columns(3)
                            ->columnSpanFull(),

                        TextInput::make('mmr_switch_otb')
                            ->label('MMR Switch/OTB Provider*')
                            ->placeholder('Contoh: MMR-01 / OTB-A2')
                            ->columnSpanFull(),

                        TextInput::make('rack_switch_otb_port')
                            ->label('Rack/Switch/OTB – No. Port')
                            ->placeholder('Contoh: Rack B04 / Port 12')
                            ->columnSpanFull(),

                        TextInput::make('tanggal_pelaksanaan')
                            ->label('Tanggal Pelaksanaan Pekerjaan / Action Date')
                            ->placeholder('Contoh: 25 November 2026')
                            ->columnSpanFull(),

                        Textarea::make('keterangan')
                            ->label('Keterangan / Annotation')
                            ->rows(2)
                            ->placeholder('Catatan tambahan (opsional)')
                            ->columnSpanFull(),
                    ]),

                Section::make('Penanda Tangan (Footer Dokumen)')
                    ->description('Isi nama, jabatan, dan/atau upload gambar tanda tangan (PNG/JPG) jika diperlukan.')
                    ->icon('heroicon-o-pencil-square')
                    ->columns(2)
                    ->schema([
                        TextInput::make('ttd_pelanggan_nama')
                            ->label('Nama TTD Pelanggan Penyedia Layanan')
                            ->placeholder('Kosongkan jika sudah terisi di PDF'),

                        TextInput::make('ttd_pelanggan_jabatan')
                            ->label('Jabatan TTD Pelanggan Penyedia Layanan')
                            ->placeholder('Kosongkan jika sudah terisi di PDF'),

                        TextInput::make('ttd_penyedia_nama')
                            ->label('Nama TTD Penyedia Layanan')
                            ->placeholder('Kosongkan jika sudah terisi di PDF'),

                        TextInput::make('ttd_penyedia_jabatan')
                            ->label('Jabatan TTD Penyedia Layanan')
                            ->placeholder('Kosongkan jika sudah terisi di PDF'),
                    ]),

                Section::make('Kalibrasi Posisi & Ukuran Font (Opsional)')
                    ->description('Sesuaikan jika PDF lampiran memiliki margin atau skala sedikit berbeda.')
                    ->icon('heroicon-o-adjustments-horizontal')
                    ->collapsed()
                    ->columns(2)
                    ->schema([
                        TextInput::make('font_size')
                            ->label('Ukuran Font (pt)')
                            ->numeric()
                            ->step('0.5')
                            ->default(8.5),

                        TextInput::make('ttd_scale')
                            ->label('Skala Gambar TTD (%)')
                            ->numeric()
                            ->minValue(30)
                            ->maxValue(250)
                            ->step('10')
                            ->default(100),

                        TextInput::make('page_number')
                            ->label('Halaman Target')
                            ->numeric()
                            ->minValue(1)
                            ->default(1),

                        TextInput::make('offset_x')
                            ->label('Geser Horizontal (Offset X, pt)')
                            ->helperText('Positif = geser kanan, Negatif = geser kiri')
                            ->numeric()
                            ->step('1')
                            ->default(0),

                        TextInput::make('offset_y')
                            ->label('Geser Vertikal (Offset Y, pt)')
                            ->helperText('Positif = geser atas, Negatif = geser bawah')
                            ->numeric()
                            ->step('1')
                            ->default(0),

                        Checkbox::make('cover_speed_unit')
                            ->label("Timpa teks 'Mbps/Gbps' bawaan saat kolom Kecepatan diisi")
                            ->default(true)
                            ->columnSpanFull(),
                    ]),
            ]);
    }

    public function resetForm(): void
    {
        $this->form->fill($this->getDefaultFormData());
        $this->dispatch('cross-connect-form-reset');

        Notification::make()
            ->info()
            ->title('Isian form direset')
            ->body('Semua input dikosongkan kembali. File PDF lampiran tetap terpasang.')
            ->send();
    }

    protected function getHeaderActions(): array
    {
        return [
            Action::make('resetForm')
                ->label('Reset Isian Form')
                ->icon('heroicon-o-arrow-uturn-left')
                ->color('gray')
                ->requiresConfirmation()
                ->action(fn () => $this->resetForm()),
        ];
    }
}
