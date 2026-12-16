<?php

use App\Models\User;
use App\Models\WhatsappMessage;
use Illuminate\Support\Facades\Http;

use function Pest\Laravel\actingAs;
use function Pest\Laravel\get;

test('guest diarahkan ke login pada halaman terproteksi', function () {
    get('/')->assertRedirect('/login');
    get('/whatsapp-messages')->assertRedirect('/login');
    get('/settings')->assertRedirect('/login');
});

test('halaman login dapat diakses oleh guest', function () {
    get('/login')
        ->assertOk()
        ->assertSee('Auth\/Login', false);
});

test('halaman utama Inertia dapat diakses oleh user terautentikasi', function () {
    Http::fake();
    $user = User::factory()->create(['is_active' => true]);

    actingAs($user)->get('/')->assertOk()->assertSee('Dashboard');
    actingAs($user)->get('/settings')->assertOk()->assertSee('Admin\/Settings', false);
    actingAs($user)->get('/whatsapp-messages')->assertOk()->assertSee('Admin\/WhatsappMessages', false);
    actingAs($user)->get('/whatsapp-gateway')->assertOk()->assertSee('Admin\/WhatsappGateway', false);
});

test('whatsapp messages hanya menampilkan pesan keluar yang berisi sapaan pagi, siang, sore, atau malam', function () {
    Http::fake();
    $user = User::factory()->create(['is_active' => true]);

    WhatsappMessage::create([
        'event' => 'message.outgoing',
        'from' => '6281111111111',
        'body' => 'Selamat Pagi tim NOC, link normal.',
        'payload' => ['direction' => 'outgoing', 'chat_name' => 'Grup NOC'],
    ]);

    WhatsappMessage::create([
        'event' => 'message.outgoing',
        'from' => '6282222222222',
        'body' => 'Pesan biasa tanpa sapaan',
        'payload' => ['direction' => 'outgoing', 'chat_name' => 'Kontak Biasa'],
    ]);

    WhatsappMessage::create([
        'event' => 'message.incoming',
        'from' => '6283333333333',
        'body' => 'Selamat Pagi juga pak',
        'payload' => ['direction' => 'incoming', 'push_name' => 'Pengirim Masuk'],
    ]);

    actingAs($user)
        ->get('/whatsapp-messages')
        ->assertOk()
        ->assertSee('Grup NOC')
        ->assertDontSee('Kontak Biasa')
        ->assertDontSee('Pengirim Masuk');
});
