<?php

use App\Models\User;
use Inertia\Testing\AssertableInertia as Assert;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;

use function Pest\Laravel\actingAs;

test('user tanpa permission ditolak 403 saat mengakses menu terproteksi', function () {
    $user = User::factory()->create(['is_active' => true]);

    actingAs($user)->get('/')->assertOk();
    actingAs($user)->get('/end-user-logs')->assertForbidden();
    actingAs($user)->get('/activity-logs')->assertForbidden();
    actingAs($user)->get('/users')->assertForbidden();
    actingAs($user)->get('/roles')->assertForbidden();
    actingAs($user)->get('/settings')->assertForbidden();
    actingAs($user)->get('/whatsapp-gateway')->assertForbidden();
    actingAs($user)->get('/trouble-directory')->assertForbidden();
});

test('user dengan permission terbatas hanya bisa mengakses menu dan aksi yang diizinkan', function () {
    Permission::firstOrCreate(['name' => 'ViewAny:EndUserLog', 'guard_name' => 'web']);
    $role = Role::firstOrCreate(['name' => 'viewer_end_user', 'guard_name' => 'web']);
    $role->syncPermissions(['ViewAny:EndUserLog']);

    $user = User::factory()->create(['is_active' => true]);
    $user->assignRole($role);

    actingAs($user)
        ->get('/end-user-logs')
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->where('auth.user.is_super_admin', false)
            ->has('auth.user.permissions', 1)
            ->where('auth.user.permissions.0', 'ViewAny:EndUserLog')
        );

    actingAs($user)->post('/end-user-logs', [])->assertForbidden();
    actingAs($user)->get('/users')->assertForbidden();
    actingAs($user)->get('/roles')->assertForbidden();
});

test('super_admin dapat mengakses semua menu termasuk settings dan whatsapp gateway', function () {
    $role = Role::firstOrCreate(['name' => 'super_admin', 'guard_name' => 'web']);
    $admin = User::factory()->create(['is_active' => true]);
    $admin->assignRole($role);

    actingAs($admin)->get('/')->assertOk();
    actingAs($admin)->get('/end-user-logs')->assertOk();
    actingAs($admin)->get('/users')->assertOk();
    actingAs($admin)->get('/roles')->assertOk();
    actingAs($admin)->get('/settings')->assertOk();
    actingAs($admin)->get('/whatsapp-gateway')->assertOk();
    actingAs($admin)->get('/trouble-directory')->assertOk();
});
