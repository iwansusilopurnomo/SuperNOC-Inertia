<?php

use App\Models\AppSetting;
use App\Models\OrderBarang;
use App\Models\User;
use App\Models\WhatsappMessage;
use Illuminate\Support\Facades\Http;

use function Pest\Laravel\actingAs;
use function Pest\Laravel\get;
use function Pest\Laravel\post;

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

test('nomor tujuan approval dan notifikasi whatsapp dapat dikonfigurasi dari halaman settings', function () {
    $this->withoutMiddleware(\Illuminate\Foundation\Http\Middleware\PreventRequestForgery::class);
    $user = User::factory()->create(['is_active' => true]);

    actingAs($user)
        ->post('/settings', [
            'brand_name' => 'SuperNOC',
            'brand_subtitle' => 'GMDP Operations',
            'wa_dc_visit_approval_to' => '+6281122334455',
            'wa_metro_reminder_to' => '120363024829104812@g.us',
            'wa_order_noc' => '+6289988776655',
        ])
        ->assertRedirect();

    $recipients = AppSetting::whatsappRecipients();
    expect($recipients['dc_visit_approval'])->toBe('+6281122334455')
        ->and($recipients['metro_reminder'])->toBe('120363024829104812@g.us')
        ->and($recipients['order_noc'])->toBe('+6289988776655');

    $nocApprovers = OrderBarang::getApproversFor('NOC');
    expect($nocApprovers)->toHaveCount(1)
        ->and($nocApprovers[0]['nomor'])->toBe('+6289988776655');
});

test('template import activity logs mengunduh file xlsx dengan nama dan mime type yang benar', function () {
    $user = User::factory()->create(['is_active' => true]);

    actingAs($user)
        ->get('/activity-logs/import-template')
        ->assertOk()
        ->assertDownload('template-import-activity-logs.xlsx')
        ->assertHeader('content-type', 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
});
