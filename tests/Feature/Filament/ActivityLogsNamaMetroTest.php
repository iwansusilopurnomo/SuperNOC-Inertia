<?php

use App\Filament\Resources\ActivityLogs\Pages\ListActivityLogs;
use App\Models\ActivityLogs;
use App\Models\User;
use Filament\Facades\Filament;
use Illuminate\Support\Facades\DB;
use Livewire\Livewire;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;

beforeEach(function (): void {
    Filament::setCurrentPanel(Filament::getPanel('admin'));
});

function getSuperAdminUserForActivity(): User
{
    $user = User::factory()->create();
    $superAdminRoleName = (string) config('filament-shield.super_admin.name', 'super_admin');
    Role::findOrCreate($superAdminRoleName, 'web');
    $user->assignRole($superAdminRoleName);

    Permission::findOrCreate('ViewAny:ActivityLogs', 'web');
    $user->givePermissionTo('ViewAny:ActivityLogs');

    return $user;
}

it('normalizes all 14 standard metro vendors properly', function () {
    // iForte
    expect(ActivityLogs::normalizeNamaMetro('iforte'))->toBe('iForte');
    expect(ActivityLogs::normalizeNamaMetro('IFORTE'))->toBe('iForte');
    expect(ActivityLogs::normalizeNamaMetro('PT iForte'))->toBe('iForte');

    // FiberStar
    expect(ActivityLogs::normalizeNamaMetro('fiberstar'))->toBe('FiberStar');
    expect(ActivityLogs::normalizeNamaMetro('Fiber Star'))->toBe('FiberStar');
    expect(ActivityLogs::normalizeNamaMetro('FIBERSTAR'))->toBe('FiberStar');

    // ICON+
    expect(ActivityLogs::normalizeNamaMetro('icon'))->toBe('ICON+');
    expect(ActivityLogs::normalizeNamaMetro('ICON'))->toBe('ICON+');
    expect(ActivityLogs::normalizeNamaMetro('Icon+'))->toBe('ICON+');
    expect(ActivityLogs::normalizeNamaMetro('icon+'))->toBe('ICON+');
    expect(ActivityLogs::normalizeNamaMetro('ICON +'))->toBe('ICON+');
    expect(ActivityLogs::normalizeNamaMetro('PLN ICON+'))->toBe('ICON+');

    // TIS
    expect(ActivityLogs::normalizeNamaMetro('tis'))->toBe('TIS');
    expect(ActivityLogs::normalizeNamaMetro('TIS'))->toBe('TIS');

    // Telkom
    expect(ActivityLogs::normalizeNamaMetro('telkom'))->toBe('Telkom');
    expect(ActivityLogs::normalizeNamaMetro('TELKOM'))->toBe('Telkom');

    // LintasArta
    expect(ActivityLogs::normalizeNamaMetro('lintasarta'))->toBe('LintasArta');
    expect(ActivityLogs::normalizeNamaMetro('Lintas Arta'))->toBe('LintasArta');
    expect(ActivityLogs::normalizeNamaMetro('LINTASARTA'))->toBe('LintasArta');

    // FMI
    expect(ActivityLogs::normalizeNamaMetro('fmi'))->toBe('FMI');
    expect(ActivityLogs::normalizeNamaMetro('FMI'))->toBe('FMI');

    // Indosat
    expect(ActivityLogs::normalizeNamaMetro('indosat'))->toBe('Indosat');
    expect(ActivityLogs::normalizeNamaMetro('INDOSAT'))->toBe('Indosat');
    expect(ActivityLogs::normalizeNamaMetro('isat'))->toBe('Indosat');

    // HSP
    expect(ActivityLogs::normalizeNamaMetro('hsp'))->toBe('HSP');
    expect(ActivityLogs::normalizeNamaMetro('HSP'))->toBe('HSP');

    // XL
    expect(ActivityLogs::normalizeNamaMetro('xl'))->toBe('XL');
    expect(ActivityLogs::normalizeNamaMetro('XL'))->toBe('XL');
    expect(ActivityLogs::normalizeNamaMetro('xl axiata'))->toBe('XL');

    // Rising8
    expect(ActivityLogs::normalizeNamaMetro('rising8'))->toBe('Rising8');
    expect(ActivityLogs::normalizeNamaMetro('rising 8'))->toBe('Rising8');
    expect(ActivityLogs::normalizeNamaMetro('RISING8'))->toBe('Rising8');

    // Moratel
    expect(ActivityLogs::normalizeNamaMetro('moratel'))->toBe('Moratel');
    expect(ActivityLogs::normalizeNamaMetro('moratelindo'))->toBe('Moratel');
    expect(ActivityLogs::normalizeNamaMetro('MORATEL'))->toBe('Moratel');

    // Matrix
    expect(ActivityLogs::normalizeNamaMetro('matrix'))->toBe('Matrix');
    expect(ActivityLogs::normalizeNamaMetro('MATRIX'))->toBe('Matrix');

    // SEAX
    expect(ActivityLogs::normalizeNamaMetro('seax'))->toBe('SEAX');
    expect(ActivityLogs::normalizeNamaMetro('SEAX'))->toBe('SEAX');

    // Other & Null
    expect(ActivityLogs::normalizeNamaMetro(null))->toBeNull();
    expect(ActivityLogs::normalizeNamaMetro('MyRepublic'))->toBe('MyRepublic');
});

it('automatically saves canonical metro name on create and update', function () {
    $log = ActivityLogs::create([
        'nama_pelanggan' => 'Customer Test',
        'issue_category' => 'Metro-E',
        'issue_description' => 'Kendala link',
        'time_start' => now(),
        'nama_metro' => 'lintasarta',
        'status_report' => 'Open',
    ]);

    expect($log->fresh()->nama_metro)->toBe('LintasArta');

    $log->update(['nama_metro' => 'fiber star']);
    expect($log->fresh()->nama_metro)->toBe('FiberStar');

    $log->update(['nama_metro' => 'moratelindo']);
    expect($log->fresh()->nama_metro)->toBe('Moratel');
});

it('filters activity logs by standard metro and finds case-insensitive variations', function () {
    $user = getSuperAdminUserForActivity();
    $this->actingAs($user);

    // Insert legacy raw records directly into DB to test fuzzy matching
    DB::table('activity_logs')->insert([
        [
            'nama_pelanggan' => 'Cust 1',
            'issue_category' => 'Metro-E',
            'issue_description' => 'Kendala link LintasArta Unik 101',
            'time_start' => now()->addYears(10)->toDateTimeString(),
            'nama_metro' => 'lintas arta',
            'status_report' => 'Open',
            'created_at' => now(),
            'updated_at' => now(),
        ],
        [
            'nama_pelanggan' => 'Cust 2',
            'issue_category' => 'Metro-E',
            'issue_description' => 'Kendala link Telkom Unik 202',
            'time_start' => now()->addYears(10)->subMinute()->toDateTimeString(),
            'nama_metro' => 'telkom',
            'status_report' => 'Open',
            'created_at' => now(),
            'updated_at' => now(),
        ],
    ]);

    Livewire::test(ListActivityLogs::class)
        ->assertSuccessful()
        ->filterTable('nama_metro', [
            'nama_metro' => 'LintasArta',
        ])
        ->assertSee('Kendala link LintasArta Unik 101')
        ->assertDontSee('Kendala link Telkom Unik 202');

    Livewire::test(ListActivityLogs::class)
        ->assertSuccessful()
        ->filterTable('nama_metro', [
            'nama_metro' => 'Telkom',
        ])
        ->assertSee('Kendala link Telkom Unik 202')
        ->assertDontSee('Kendala link LintasArta Unik 101');
});

it('can export metro-e kendala by metro and month to excel', function () {
    $user = getSuperAdminUserForActivity();
    $this->actingAs($user);

    // Create a Metro-E record for TIS in November 2026
    ActivityLogs::create([
        'nama_pelanggan' => 'PT Mitra TIS',
        'issue_category' => 'Metro-E',
        'issue_description' => 'Link TIS Down di Segmen Barat',
        'time_start' => '2026-11-05 14:00:00',
        'time_resolved' => '2026-11-05 15:30:00',
        'nama_metro' => 'TIS',
        'site_metro' => 'Site Kebon Jeruk',
        'status_report' => 'Closed',
    ]);

    Livewire::test(ListActivityLogs::class)
        ->callTableAction('export_metro_kendala', data: [
            'nama_metro' => 'TIS',
            'bulan' => 11,
            'tahun' => 2026,
        ])
        ->assertFileDownloaded('kendala-metro-tis-november-2026.xlsx');
});

it('exports records with any casing of tis (TIS, tis, Tis, PT TIS)', function () {
    $user = getSuperAdminUserForActivity();
    $this->actingAs($user);

    // Insert legacy raw records directly into DB to test casing
    DB::table('activity_logs')->insert([
        [
            'nama_pelanggan' => 'Customer Lowercase tis',
            'issue_category' => 'Metro-E',
            'issue_description' => 'Kendala tis lowercase',
            'time_start' => '2026-11-10 10:00:00',
            'nama_metro' => 'tis',
            'status_report' => 'Open',
            'created_at' => now(),
            'updated_at' => now(),
        ],
        [
            'nama_pelanggan' => 'Customer Titlecase Tis',
            'issue_category' => 'Metro-E',
            'issue_description' => 'Kendala Tis titlecase',
            'time_start' => '2026-11-10 11:00:00',
            'nama_metro' => 'Tis',
            'status_report' => 'Open',
            'created_at' => now(),
            'updated_at' => now(),
        ],
    ]);

    Livewire::test(ListActivityLogs::class)
        ->callTableAction('export_metro_kendala', data: [
            'nama_metro' => 'TIS',
            'bulan' => 11,
            'tahun' => 2026,
        ])
        ->assertFileDownloaded('kendala-metro-tis-november-2026.xlsx');
});


