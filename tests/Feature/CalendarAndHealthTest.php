<?php

use App\Models\CalendarEvent;
use App\Models\DataCenterVisit;
use App\Models\User;
use Inertia\Testing\AssertableInertia as Assert;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;

use function Pest\Laravel\actingAs;

test('super_admin dapat melihat event di Kalender Operasional dan mengakses System Health', function () {
    $admin = User::factory()->create(['is_active' => true]);
    $admin->assignRole(Role::firstOrCreate(['name' => 'super_admin', 'guard_name' => 'web']));

    DataCenterVisit::create([
        'nama_perusahaan' => 'PT Nusantara DC',
        'lokasi_datacenter' => 'IDC-3D',
        'tujuan_kunjungan' => 'Maintenance Rack',
        'tanggal_kunjungan' => '2026-12-15',
        'status_kunjungan' => 'pending',
    ]);

    actingAs($admin)
        ->get('/calendar?month=2026-12')
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('Operational/Calendar')
            ->where('month', '2026-12')
            ->where('counts.dc_visit', 1)
            ->where('events.0.title', 'PT Nusantara DC')
        );

    actingAs($admin)
        ->get('/admin/system-health')
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('Admin/SystemHealth')
            ->where('database.connected', true)
            ->has('schedulers', 3)
        );
});

test('kalender hanya menampilkan sumber yang diizinkan dan system health ditolak untuk non-super_admin', function () {
    Permission::firstOrCreate(['name' => 'ViewAny:DataCenterVisit', 'guard_name' => 'web']);
    $role = Role::firstOrCreate(['name' => 'dc_viewer', 'guard_name' => 'web']);
    $role->syncPermissions(['ViewAny:DataCenterVisit']);

    $user = User::factory()->create(['is_active' => true]);
    $user->assignRole($role);

    actingAs($user)
        ->get('/calendar?month=2026-12')
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->where('sources', ['manual', 'dc_visit'])
        );

    actingAs($user)->get('/admin/system-health')->assertForbidden();
    actingAs($user)->post('/admin/system-health/clear-cache')->assertForbidden();
});

test('user dapat menambah, mengedit, dan menghapus event manual di kalender', function () {
    $user = User::factory()->create(['is_active' => true]);

    actingAs($user)->post('/calendar/events', [
        'title' => 'Maintenance Core Solo',
        'category' => 'Maintenance',
        'event_date' => '2026-12-28',
        'event_time' => '23:00',
        'description' => 'Upgrade firmware',
        'send_wa_reminder' => true,
        'wa_recipients' => ['0812-7272-7953', '+62 856-4311-1309'],
    ])->assertRedirect();

    $event = CalendarEvent::first();
    expect($event)->not->toBeNull();
    expect($event->title)->toBe('Maintenance Core Solo');
    expect($event->send_wa_reminder)->toBeTrue();
    expect($event->wa_recipients)->toBe(['6281272727953', '6285643111309']);

    actingAs($user)->put("/calendar/events/{$event->id}", [
        'title' => 'Maintenance Core Solo (Reschedule)',
        'category' => 'Maintenance',
        'event_date' => '2026-12-29',
        'event_time' => '01:00',
        'description' => 'Ditunda 2 jam',
    ])->assertRedirect();

    $event->refresh();
    expect($event->title)->toBe('Maintenance Core Solo (Reschedule)');

    actingAs($user)->delete("/calendar/events/{$event->id}")->assertRedirect();
    expect(CalendarEvent::count())->toBe(0);
});
