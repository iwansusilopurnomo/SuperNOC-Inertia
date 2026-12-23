<?php

use App\Models\DaftarAktivasiClient;
use App\Models\DaftarMetro;
use App\Models\Reseller;
use App\Models\User;
use Inertia\Testing\AssertableInertia as Assert;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;

use function Pest\Laravel\actingAs;

function createProfileReseller(): Reseller
{
    return Reseller::create([
        'code' => 'SUB0099',
        'name' => 'Nusantara Link',
        'full_name' => 'PT Nusantara Link Media',
        'phone' => '08123456789',
    ]);
}

test('super_admin melihat profil 360 dengan link metro yang cocok berdasarkan nama', function () {
    $admin = User::factory()->create(['is_active' => true]);
    $admin->assignRole(Role::firstOrCreate(['name' => 'super_admin', 'guard_name' => 'web']));

    $reseller = createProfileReseller();
    DaftarMetro::create(['nama_pelanggan' => 'nusantara link - site solo', 'nama_metro' => 'Lintasarta', 'id_metro' => 'MTR-1']);
    DaftarMetro::create(['nama_pelanggan' => 'Pelanggan Lain', 'nama_metro' => 'Lintasarta', 'id_metro' => 'MTR-2']);

    actingAs($admin)
        ->get("/data-reseller/{$reseller->id}")
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('ClientManagement/ResellerProfile')
            ->where('reseller.code', 'SUB0099')
            ->where('profile.sections.metros.total', 1)
            ->where('profile.sections.metros.rows.0.id_metro', 'MTR-1')
            ->where('profile.summary.metro_links', 1)
            ->where('profile.summary.total_tickets', 0)
            ->has('profile.sections.purchaseOrders')
            ->has('profile.timeline')
        );
});

test('profil 360 hanya menampilkan section yang diizinkan permission user', function () {
    foreach (['View:DaftarReseller', 'ViewAny:DaftarMetro'] as $permission) {
        Permission::firstOrCreate(['name' => $permission, 'guard_name' => 'web']);
    }
    $role = Role::firstOrCreate(['name' => 'profile_viewer', 'guard_name' => 'web']);
    $role->syncPermissions(['View:DaftarReseller', 'ViewAny:DaftarMetro']);

    $user = User::factory()->create(['is_active' => true]);
    $user->assignRole($role);
    $reseller = createProfileReseller();

    actingAs($user)
        ->get("/data-reseller/{$reseller->id}")
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->has('profile.sections.metros')
            ->missing('profile.sections.purchaseOrders')
            ->missing('profile.sections.tickets')
            ->where('profile.summary.total_tickets', null)
        );
});

test('user tanpa permission reseller ditolak mengakses profil 360', function () {
    $user = User::factory()->create(['is_active' => true]);
    $reseller = createProfileReseller();

    actingAs($user)->get("/data-reseller/{$reseller->id}")->assertForbidden();
});

test('profil 360 mengecualikan baris PO dari tabel aktivasi layanan', function () {
    $admin = User::factory()->create(['is_active' => true]);
    $admin->assignRole(Role::firstOrCreate(['name' => 'super_admin', 'guard_name' => 'web']));

    $reseller = createProfileReseller();
    DaftarAktivasiClient::create([
        'nama_pelanggan' => 'PT Nusantara Link Media',
        'nama_layanan' => 'Internet',
        'kapasitas_layanan' => '1000',
        'vlan_id' => '602',
    ]);
    foreach (['PO Layanan Baru', 'PO Upgrade', 'PO Downgrade'] as $poType) {
        DaftarAktivasiClient::create([
            'nama_pelanggan' => 'PT Nusantara Link Media',
            'nama_layanan' => $poType,
            'kapasitas_layanan' => '16000',
            'vlan_id' => '-',
        ]);
    }

    actingAs($admin)
        ->get("/data-reseller/{$reseller->id}")
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->where('profile.summary.aktivasi', 1)
            ->where('profile.sections.aktivasi.total', 1)
            ->where('profile.sections.aktivasi.rows.0.nama_layanan', 'Internet')
        );
});
