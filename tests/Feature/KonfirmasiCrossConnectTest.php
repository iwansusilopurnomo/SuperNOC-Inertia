<?php

use App\Models\User;

use function Pest\Laravel\actingAs;
use function Pest\Laravel\get;

test('guest tidak dapat mengakses halaman isi pdf konfirmasi cross connect', function () {
    get('/konfirmasi-cross-connect')->assertRedirect('/login');
});

test('user terautentikasi dapat membuka halaman isi pdf konfirmasi cross connect di Inertia', function () {
    $user = User::factory()->create(['is_active' => true]);

    actingAs($user)
        ->get('/konfirmasi-cross-connect')
        ->assertOk()
        ->assertSee('DataCenter\/KonfirmasiCrossConnect', false)
        ->assertSee('pdf-lib.min.js');
});
