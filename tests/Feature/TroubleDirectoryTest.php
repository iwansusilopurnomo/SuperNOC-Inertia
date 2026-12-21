<?php

use App\Enums\Operational\TroubleCategory;
use App\Models\Operational\TroubleCompany;
use App\Models\Operational\TroubleProcedure;
use App\Models\User;
use Illuminate\Foundation\Http\Middleware\PreventRequestForgery;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Spatie\Permission\Models\Permission;

use function Pest\Laravel\actingAs;
use function Pest\Laravel\get;

test('guest diarahkan ke login saat mengakses direktori eskalasi', function () {
    get('/trouble-directory')->assertRedirect('/login');
});

test('user terautentikasi dapat melihat, memfilter, dan mencari direktori eskalasi & SOP', function () {
    $user = User::factory()->create(['is_active' => true]);
    Permission::firstOrCreate(['name' => 'ViewAny:TroubleCompany', 'guard_name' => 'web']);
    $user->givePermissionTo('ViewAny:TroubleCompany');

    $metro = TroubleCompany::create([
        'category' => TroubleCategory::Metro,
        'name' => 'PT Moratelindo',
        'group_name' => 'NOC GMDP x Moratel',
    ]);
    $metro->syncContacts([
        'phone' => [['value' => '081234567890', 'name' => 'Budi', 'title' => 'NOC 24/7']],
        'email' => [['value' => 'noc@moratel.co.id', 'name' => null, 'title' => 'Ticket']],
        'portal' => [],
    ]);
    $metro->procedures()->create([
        'sort_order' => 1,
        'title' => 'Cek Redaman SFP',
        'description' => 'Pastikan RX optical dalam ambang normal.',
    ]);

    TroubleCompany::create([
        'category' => TroubleCategory::IpTransit,
        'name' => 'NTT Global',
        'group_name' => 'NOC NTT',
    ]);

    actingAs($user)
        ->get('/trouble-directory')
        ->assertOk()
        ->assertSee('Operational\/TroubleDirectory', false)
        ->assertSee('PT Moratelindo')
        ->assertSee('NTT Global');

    actingAs($user)
        ->get('/trouble-directory?category=METRO')
        ->assertOk()
        ->assertSee('PT Moratelindo')
        ->assertDontSee('NTT Global');

    actingAs($user)
        ->get('/trouble-directory?search=Redaman')
        ->assertOk()
        ->assertSee('PT Moratelindo')
        ->assertDontSee('NTT Global');
});

test('user dapat menambah, mengubah, dan menghapus vendor beserta kontak eskalasinya', function () {
    $this->withoutMiddleware(PreventRequestForgery::class);
    $user = User::factory()->create(['is_active' => true]);
    foreach (['Create:TroubleCompany', 'Update:TroubleCompany', 'Delete:TroubleCompany'] as $perm) {
        Permission::firstOrCreate(['name' => $perm, 'guard_name' => 'web']);
    }
    $user->givePermissionTo(['Create:TroubleCompany', 'Update:TroubleCompany', 'Delete:TroubleCompany']);

    actingAs($user)
        ->post('/trouble-directory/companies', [
            'category' => TroubleCategory::IpTransit->value,
            'name' => 'Telin Transit',
            'group_name' => 'GMDP x Telin',
            'contacts' => [
                'phone' => [['value' => '081111222333', 'name' => 'Andi', 'title' => 'Level 1']],
                'email' => [['value' => 'noc@telin.net', 'name' => '', 'title' => 'NOC']],
                'portal' => [['value' => 'https://portal.telin.net', 'name' => '', 'title' => 'Portal']],
            ],
        ])
        ->assertRedirect();

    $company = TroubleCompany::where('name', 'Telin Transit')->first();
    expect($company)->not->toBeNull()
        ->and($company->group_name)->toBe('GMDP x Telin')
        ->and($company->contacts()->count())->toBe(3);

    actingAs($user)
        ->put("/trouble-directory/companies/{$company->id}", [
            'category' => TroubleCategory::IpTransit->value,
            'name' => 'Telin Global',
            'group_name' => 'GMDP x Telin Global',
            'contacts' => [
                'phone' => [['value' => '089999888777', 'name' => 'Rina', 'title' => 'Level 2']],
                'email' => [],
                'portal' => [],
            ],
        ])
        ->assertRedirect();

    $company->refresh();
    expect($company->name)->toBe('Telin Global')
        ->and($company->contacts()->count())->toBe(1)
        ->and($company->contactsInput('phone')[0]['value'])->toBe('089999888777');

    actingAs($user)
        ->delete("/trouble-directory/companies/{$company->id}")
        ->assertRedirect();

    expect(TroubleCompany::find($company->id))->toBeNull()
        ->and(\App\Models\Operational\TroubleContact::where('company_id', $company->id)->count())->toBe(0);
});

test('user dapat menambah, mengubah, dan menghapus langkah SOP beserta lampiran gambar', function () {
    $this->withoutMiddleware(PreventRequestForgery::class);
    Storage::fake('public');
    $user = User::factory()->create(['is_active' => true]);
    foreach (['Create:TroubleCompany', 'Update:TroubleCompany', 'Delete:TroubleCompany'] as $perm) {
        Permission::firstOrCreate(['name' => $perm, 'guard_name' => 'web']);
    }
    $user->givePermissionTo(['Create:TroubleCompany', 'Update:TroubleCompany', 'Delete:TroubleCompany']);

    $company = TroubleCompany::create([
        'category' => TroubleCategory::Ix,
        'name' => 'IIX Jakarta',
    ]);

    actingAs($user)
        ->post("/trouble-directory/companies/{$company->id}/procedures", [
            'sort_order' => 1,
            'title' => 'Cek BGP Peer State',
            'description' => 'Jalankan show bgp summary pada router core.',
            'image' => UploadedFile::fake()->image('bgp.png', 400, 300),
        ])
        ->assertRedirect();

    $procedure = TroubleProcedure::where('company_id', $company->id)->first();
    expect($procedure)->not->toBeNull()
        ->and($procedure->title)->toBe('Cek BGP Peer State')
        ->and($procedure->image_path)->not->toBeNull();
    Storage::disk('public')->assertExists($procedure->image_path);

    $oldImagePath = $procedure->image_path;

    actingAs($user)
        ->post("/trouble-directory/procedures/{$procedure->id}", [
            'sort_order' => 2,
            'title' => 'Eskalasi ke NOC IIX',
            'description' => 'Kirim hasil traceroute.',
            'remove_image' => true,
        ])
        ->assertRedirect();

    $procedure->refresh();
    expect($procedure->sort_order)->toBe(2)
        ->and($procedure->title)->toBe('Eskalasi ke NOC IIX')
        ->and($procedure->image_path)->toBeNull();
    Storage::disk('public')->assertMissing($oldImagePath);

    actingAs($user)
        ->delete("/trouble-directory/procedures/{$procedure->id}")
        ->assertRedirect();

    expect(TroubleProcedure::find($procedure->id))->toBeNull();
});
