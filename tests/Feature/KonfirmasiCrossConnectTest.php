<?php

use App\Filament\Pages\KonfirmasiCrossConnect;
use App\Models\User;
use Livewire\Livewire;

use function Pest\Laravel\actingAs;
use function Pest\Laravel\get;

test('guest tidak dapat mengakses halaman isi pdf konfirmasi cross connect', function () {
    get('/konfirmasi-cross-connect')->assertRedirect('/login');
});

test('user terautentikasi dapat membuka halaman isi pdf konfirmasi cross connect dengan fitur lampirkan pdf manual', function () {
    config()->set('app.env', 'local');
    $user = User::factory()->create(['is_active' => true]);

    actingAs($user)
        ->get('/konfirmasi-cross-connect')
        ->assertOk()
        ->assertSee('Isi PDF Konfirmasi Cross Connect')
        ->assertSee('1. Lampirkan File PDF')
        ->assertSee('Upload Gambar Tanda Tangan (Opsional)')
        ->assertSee('TTD Pelanggan Penyedia Layanan')
        ->assertSee('TTD Penyedia Layanan')
        ->assertSee('2. Preview & Generate PDF')
        ->assertSee('pdf-lib.min.js');
});

test('form konfirmasi cross connect bersifat opsional penuh dan mendukung reset form tanpa error', function () {
    config()->set('app.env', 'local');
    $user = User::factory()->create(['is_active' => true]);

    actingAs($user);

    Livewire::test(KonfirmasiCrossConnect::class)
        ->assertSet('data.penyedia_nama', '')
        ->assertSet('data.pelanggan_nama', '')
        ->assertSet('data.font_size', 8.5)
        ->assertSet('data.ttd_scale', 100)
        ->set('data.pelanggan_nama', 'Siti Aminah')
        ->set('data.pelanggan_perusahaan', 'PT Pelanggan Mandiri')
        ->set('data.pelanggan_penanggung_jawab', true)
        ->assertSet('data.penyedia_nama', '')
        ->assertSet('data.pelanggan_nama', 'Siti Aminah')
        ->call('resetForm')
        ->assertSet('data.pelanggan_nama', '')
        ->assertSet('data.pelanggan_penanggung_jawab', false)
        ->assertDispatched('cross-connect-form-reset');
});
