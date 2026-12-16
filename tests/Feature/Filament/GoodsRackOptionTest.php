<?php

use App\Filament\Resources\GoodsIns\Pages\CreateGoodsIn;
use App\Filament\Resources\GoodsOuts\Pages\CreateGoodsOut;
use App\Models\GoodsIn;
use App\Models\GoodsOut;
use App\Models\User;
use Filament\Facades\Filament;
use Livewire\Livewire;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;

beforeEach(function (): void {
    Filament::setCurrentPanel(Filament::getPanel('admin'));
});

function getSuperAdminUserForGoodsRack(): User
{
    $user = User::factory()->create(['is_active' => true]);
    $superAdminRoleName = (string) config('filament-shield.super_admin.name', 'super_admin');
    Role::findOrCreate($superAdminRoleName, 'web');
    $user->assignRole($superAdminRoleName);

    foreach (['ViewAny:GoodsIn', 'Create:GoodsIn', 'ViewAny:GoodsOut', 'Create:GoodsOut'] as $perm) {
        Permission::findOrCreate($perm, 'web');
        $user->givePermissionTo($perm);
    }

    return $user;
}

it('can select rack WI-105 when creating GoodsIn (Surat Masuk Barang)', function () {
    $user = getSuperAdminUserForGoodsRack();
    $this->actingAs($user);

    Livewire::test(CreateGoodsIn::class)
        ->fillForm([
            'nama_pelanggan'      => 'PT Pelanggan Masuk',
            'vendor_perangkat'    => 'MikroTik',
            'jenis_perangkat'     => 'Router',
            'tipe_perangkat'      => 'CCR2004-1G-12S+2XS',
            'sn_perangkat'        => 'SN-WI105-IN',
            'tanggal_perangkat'   => '2026-12-08',
            'dc_perangkat'        => 'IDC-3D',
            'rack_perangkat'      => ['WI-105'],
            'sfp_perangkat'       => 'GMDP',
            'pc_perangkat'        => 'GMDP',
            'owner_perangkat'     => 'GMDP',
            'status_perangkat'    => 'Pending',
            'deskripsi_perangkat' => 'Pemasangan router di rack WI-105',
        ])
        ->call('create')
        ->assertHasNoFormErrors();

    $record = GoodsIn::where('sn_perangkat', 'SN-WI105-IN')->first();
    expect($record)->not->toBeNull()
        ->and($record->rack_perangkat)->toContain('WI-105');
});

it('can select rack WI-105 when creating GoodsOut (Surat Keluar Barang)', function () {
    $user = getSuperAdminUserForGoodsRack();
    $this->actingAs($user);

    Livewire::test(CreateGoodsOut::class)
        ->fillForm([
            'input_mode'          => 'manual',
            'nama_pelanggan'      => 'PT Pelanggan Keluar',
            'vendor_perangkat'    => 'Huawei',
            'jenis_perangkat'     => 'Switch',
            'tipe_perangkat'      => 'S5735-L48T4X-A1',
            'sn_perangkat'        => 'SN-WI105-OUT',
            'tanggal_perangkat'   => '2026-12-08',
            'dc_perangkat'        => 'IDC-3D',
            'rack_perangkat'      => ['WI-105'],
            'sfp_perangkat'       => 'Pelanggan',
            'pc_perangkat'        => 'Pelanggan',
            'owner_perangkat'     => 'Pelanggan',
            'status_perangkat'    => 'Pending',
            'deskripsi_perangkat' => 'Pengeluaran switch dari rack WI-105',
        ])
        ->call('create')
        ->assertHasNoFormErrors();

    $record = GoodsOut::where('sn_perangkat', 'SN-WI105-OUT')->first();
    expect($record)->not->toBeNull()
        ->and($record->rack_perangkat)->toContain('WI-105');
});

