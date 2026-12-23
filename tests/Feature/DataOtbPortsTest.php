<?php

use App\Models\DataOTB;
use App\Models\User;
use Inertia\Testing\AssertableInertia as Assert;
use Spatie\Permission\Models\Role;

use function Pest\Laravel\actingAs;

function createOtbFixture(int $capacity = 24): DataOTB
{
    return DataOTB::create([
        'nama_otb' => 'OTB3.GMDP.AU126',
        'nama_rack' => ['AU-126'],
        'kapasitas_otb' => $capacity,
        'terpakai_otb' => 0,
        'lokasi_otb' => 'IDC-3D',
        'jenis_perangkat' => 'OTB',
    ]);
}

test('super_admin dapat melihat visualisasi port OTB dan mengedit deskripsi port', function () {
    $admin = User::factory()->create(['is_active' => true]);
    $admin->assignRole(Role::firstOrCreate(['name' => 'super_admin', 'guard_name' => 'web']));

    $otb = createOtbFixture(12);

    actingAs($admin)
        ->get("/data-otb/{$otb->id}")
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('DataCenter/DataOtbPorts')
            ->where('otb.nama_otb', 'OTB3.GMDP.AU126')
            ->has('ports', 12)
        );

    actingAs($admin)
        ->put("/data-otb/{$otb->id}/ports/3", [
            'status' => 'terpakai',
            'deskripsi' => 'iForte 100G SAC',
            'keterangan' => 'Aktif sejak 2026',
        ])
        ->assertRedirect();

    $otb->refresh();
    expect((int) $otb->terpakai_otb)->toBe(1);
    expect((int) $otb->sisa_otb)->toBe(11);

    $this->assertDatabaseHas('data_otb_ports', [
        'data_o_t_b_id' => $otb->id,
        'port_number' => 3,
        'status' => 'terpakai',
        'deskripsi' => 'iForte 100G SAC',
    ]);

    actingAs($admin)
        ->delete("/data-otb/{$otb->id}/ports/3")
        ->assertRedirect();

    $otb->refresh();
    expect((int) $otb->terpakai_otb)->toBe(0);
    expect((int) $otb->sisa_otb)->toBe(12);
});

test('user tanpa permission DataOTB ditolak mengakses visualisasi port', function () {
    $user = User::factory()->create(['is_active' => true]);
    $otb = createOtbFixture(12);

    actingAs($user)->get("/data-otb/{$otb->id}")->assertForbidden();
    actingAs($user)->put("/data-otb/{$otb->id}/ports/1", ['status' => 'terpakai'])->assertForbidden();
});

test('perangkat jenis Switch tidak membuka halaman visualisasi port', function () {
    $admin = User::factory()->create(['is_active' => true]);
    $admin->assignRole(Role::firstOrCreate(['name' => 'super_admin', 'guard_name' => 'web']));

    $switch = DataOTB::create([
        'nama_otb' => 'SW.GMDP.TEST',
        'nama_rack' => ['Rack E7'],
        'kapasitas_otb' => 48,
        'terpakai_otb' => 1,
        'lokasi_otb' => 'Cyber APJII',
        'jenis_perangkat' => 'Switch',
    ]);

    actingAs($admin)->get("/data-otb/{$switch->id}")->assertRedirect('/data-otb');
    actingAs($admin)->put("/data-otb/{$switch->id}/ports/1", ['status' => 'terpakai'])->assertNotFound();
    actingAs($admin)->delete("/data-otb/{$switch->id}/ports/1")->assertNotFound();
});
