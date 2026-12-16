<?php

use App\Filament\Resources\ActivityLogs\Pages\CreateActivityLogs;
use App\Filament\Resources\ActivityLogs\Pages\EditActivityLogs;
use App\Filament\Resources\ActivityLogs\Pages\ListActivityLogs;
use App\Models\ActivityLogs;
use App\Models\User;
use Filament\Facades\Filament;
use Livewire\Livewire;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;

beforeEach(function (): void {
    Filament::setCurrentPanel(Filament::getPanel('admin'));
});

function getSuperAdminUserForRfoTest(): User
{
    $user = User::factory()->create(['is_active' => true]);
    $superAdminRoleName = (string) config('filament-shield.super_admin.name', 'super_admin');
    Role::findOrCreate($superAdminRoleName, 'web');
    $user->assignRole($superAdminRoleName);

    foreach (['ViewAny:ActivityLogs', 'Create:ActivityLogs', 'Update:ActivityLogs', 'View:ActivityLogs'] as $perm) {
        Permission::findOrCreate($perm, 'web');
        $user->givePermissionTo($perm);
    }

    return $user;
}

it('can create and edit activity log with vendor RFO sent timestamp', function () {
    $user = getSuperAdminUserForRfoTest();
    $this->actingAs($user);

    Livewire::test(CreateActivityLogs::class)
        ->assertFormFieldExists('rfo_sent_at')
        ->fillForm([
            'nama_pelanggan'    => 'PT Pelanggan Jaya',
            'issue_category'    => 'Metro-E',
            'issue_description' => 'Link Metro putus akibat galian',
            'time_start'        => '2026-12-04 08:00:00',
            'time_resolved'     => '2026-12-04 10:00:00',
            'rfo_sent_at'       => '2026-12-04 13:30:00',
            'nama_metro'        => 'iForte',
            'status_report'     => 'Closed',
        ])
        ->call('create')
        ->assertHasNoFormErrors();

    $log = ActivityLogs::where('nama_pelanggan', 'PT Pelanggan Jaya')->first();
    expect($log)->not->toBeNull()
        ->and($log->rfo_sent_at)->not->toBeNull()
        ->and($log->rfo_sent_at->format('Y-m-d H:i'))->toBe('2026-12-04 13:30');

    Livewire::test(EditActivityLogs::class, ['record' => $log->id])
        ->assertFormFieldExists('rfo_sent_at')
        ->fillForm([
            'rfo_sent_at' => '2026-12-04 14:45:00',
        ])
        ->call('save')
        ->assertHasNoFormErrors();

    expect($log->fresh()->rfo_sent_at->format('Y-m-d H:i'))->toBe('2026-12-04 14:45');
});

it('displays rfo_sent_at column in activity logs table and exports cleanly', function () {
    $user = getSuperAdminUserForRfoTest();
    $this->actingAs($user);

    $log = ActivityLogs::create([
        'nama_pelanggan'    => 'PT Nusantara Data',
        'issue_category'    => 'Metro-E',
        'issue_description' => 'BGP flap pada link metro',
        'time_start'        => '2026-12-04 09:00:00',
        'time_resolved'     => '2026-12-04 09:45:00',
        'rfo_sent_at'       => '2026-12-04 11:15:00',
        'nama_metro'        => 'ICON+',
        'status_report'     => 'Closed',
    ]);

    Livewire::test(ListActivityLogs::class)
        ->assertSuccessful()
        ->assertTableColumnExists('rfo_sent_at')
        ->assertCanSeeTableRecords([$log])
        ->callTableAction('export_excel')
        ->assertFileDownloaded();
});

