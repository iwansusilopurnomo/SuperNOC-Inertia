<?php

use App\Filament\Resources\DaftarMetros\Pages\ListDaftarMetros;
use App\Models\DaftarMetro;
use App\Models\User;
use Filament\Facades\Filament;
use Illuminate\Support\Facades\DB;
use Livewire\Livewire;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;

beforeEach(function (): void {
    Filament::setCurrentPanel(Filament::getPanel('admin'));
});

function getSuperAdminUserForDaftarMetro(): User
{
    $user = User::factory()->create();
    $superAdminRoleName = (string) config('filament-shield.super_admin.name', 'super_admin');
    Role::findOrCreate($superAdminRoleName, 'web');
    $user->assignRole($superAdminRoleName);

    Permission::findOrCreate('ViewAny:DaftarMetro', 'web');
    $user->givePermissionTo('ViewAny:DaftarMetro');

    return $user;
}

it('normalizes metro brand names into official PT names in DaftarMetro', function () {
    expect(DaftarMetro::normalizeNamaMetro('LintasArta'))->toBe('PT Aplikanusa Lintasarta');
    expect(DaftarMetro::normalizeNamaMetro('lintasarta'))->toBe('PT Aplikanusa Lintasarta');
    expect(DaftarMetro::normalizeNamaMetro('PT Aplikanusa Lintasarta'))->toBe('PT Aplikanusa Lintasarta');

    expect(DaftarMetro::normalizeNamaMetro('iForte'))->toBe('PT iForte Solusi Infotek');
    expect(DaftarMetro::normalizeNamaMetro('iforte'))->toBe('PT iForte Solusi Infotek');

    expect(DaftarMetro::normalizeNamaMetro('FiberStar'))->toBe('PT Mega Akses Persada');
    expect(DaftarMetro::normalizeNamaMetro('fiberstar'))->toBe('PT Mega Akses Persada');
    expect(DaftarMetro::normalizeNamaMetro('Fiber Star'))->toBe('PT Mega Akses Persada');
    expect(DaftarMetro::normalizeNamaMetro('Rising8'))->toBe('PT Mega Akses Persada');
    expect(DaftarMetro::normalizeNamaMetro('rising8'))->toBe('PT Mega Akses Persada');

    expect(DaftarMetro::normalizeNamaMetro('ICON+'))->toBe('PT Indonesia Comnets Plus');
    expect(DaftarMetro::normalizeNamaMetro('icon'))->toBe('PT Indonesia Comnets Plus');
    expect(DaftarMetro::normalizeNamaMetro('Icon'))->toBe('PT Indonesia Comnets Plus');

    expect(DaftarMetro::normalizeNamaMetro('TIS'))->toBe('PT Trans Indonesia Superkoridor');
    expect(DaftarMetro::normalizeNamaMetro('tis'))->toBe('PT Trans Indonesia Superkoridor');

    expect(DaftarMetro::normalizeNamaMetro('Telkom'))->toBe('PT Telekomunikasi Indonesia');
    expect(DaftarMetro::normalizeNamaMetro('telkom'))->toBe('PT Telekomunikasi Indonesia');

    expect(DaftarMetro::normalizeNamaMetro('FMI'))->toBe('PT Fiber Media Indonesia');
    expect(DaftarMetro::normalizeNamaMetro('fmi'))->toBe('PT Fiber Media Indonesia');

    expect(DaftarMetro::normalizeNamaMetro('Indosat'))->toBe('PT Indosat Tbk');
    expect(DaftarMetro::normalizeNamaMetro('indosat'))->toBe('PT Indosat Tbk');
    expect(DaftarMetro::normalizeNamaMetro('isat'))->toBe('PT Indosat Tbk');

    expect(DaftarMetro::normalizeNamaMetro('HSP'))->toBe('PT Parsaoran Global Datatrans');
    expect(DaftarMetro::normalizeNamaMetro('hsp'))->toBe('PT Parsaoran Global Datatrans');

    expect(DaftarMetro::normalizeNamaMetro('XL'))->toBe('PT XLSMART Telecom Sejahtera Tbk');
    expect(DaftarMetro::normalizeNamaMetro('xl'))->toBe('PT XLSMART Telecom Sejahtera Tbk');
    expect(DaftarMetro::normalizeNamaMetro('xl axiata'))->toBe('PT XLSMART Telecom Sejahtera Tbk');

    expect(DaftarMetro::normalizeNamaMetro('Moratel'))->toBe('PT Ekamas Mora Republik Tbk');
    expect(DaftarMetro::normalizeNamaMetro('moratelindo'))->toBe('PT Ekamas Mora Republik Tbk');

    expect(DaftarMetro::normalizeNamaMetro('Matrix'))->toBe('PT NAP Info Lintas Nusa');
    expect(DaftarMetro::normalizeNamaMetro('matrix'))->toBe('PT NAP Info Lintas Nusa');

    expect(DaftarMetro::normalizeNamaMetro('SEAX'))->toBe('SEAX Global');
    expect(DaftarMetro::normalizeNamaMetro('seax'))->toBe('SEAX Global');

    expect(DaftarMetro::normalizeNamaMetro(null))->toBeNull();
    expect(DaftarMetro::normalizeNamaMetro('Vendor Kustom'))->toBe('Vendor Kustom');
});

it('automatically stores official PT name on DaftarMetro model creation and update', function () {
    $metro = DaftarMetro::create([
        'nama_pelanggan' => 'Pelanggan X',
        'nama_metro' => 'fiberstar',
        'nama_sales' => 'Sales A',
    ]);

    expect($metro->fresh()->nama_metro)->toBe('PT Mega Akses Persada');

    $metro->update(['nama_metro' => 'lintasarta']);
    expect($metro->fresh()->nama_metro)->toBe('PT Aplikanusa Lintasarta');

    $metro->update(['nama_metro' => 'icon+']);
    expect($metro->fresh()->nama_metro)->toBe('PT Indonesia Comnets Plus');
});

it('filters daftar metro by PT name and finds case-insensitive variations', function () {
    $user = getSuperAdminUserForDaftarMetro();
    $this->actingAs($user);

    DB::table('daftar_metros')->insert([
        [
            'nama_pelanggan' => 'Pelanggan LintasArta',
            'id_metro' => 'ID-LINTASARTA-701',
            'nama_metro' => 'lintas arta',
            'nama_sales' => 'Sales B',
            'created_at' => now(),
            'updated_at' => now(),
        ],
        [
            'nama_pelanggan' => 'Pelanggan Telkom',
            'id_metro' => 'ID-TELKOM-702',
            'nama_metro' => 'telkom',
            'nama_sales' => 'Sales C',
            'created_at' => now(),
            'updated_at' => now(),
        ],
    ]);

    Livewire::test(ListDaftarMetros::class)
        ->assertSuccessful()
        ->filterTable('nama_metro', [
            'nama_metro' => 'PT Aplikanusa Lintasarta',
        ])
        ->assertSee('ID-LINTASARTA-701')
        ->assertDontSee('ID-TELKOM-702');

    Livewire::test(ListDaftarMetros::class)
        ->assertSuccessful()
        ->filterTable('nama_metro', [
            'nama_metro' => 'PT Telekomunikasi Indonesia',
        ])
        ->assertSee('ID-TELKOM-702')
        ->assertDontSee('ID-LINTASARTA-701');
});
