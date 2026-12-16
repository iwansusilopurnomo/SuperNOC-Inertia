<?php

use App\Filament\Resources\AuditLogs\AuditLogResource;
use App\Filament\Resources\AuditLogs\Pages\ListAuditLogs;
use App\Filament\Resources\AuditLogs\Pages\ViewAuditLog;
use App\Models\User;
use Filament\Facades\Filament;
use Livewire\Livewire;
use Spatie\Activitylog\Models\Activity;
use Spatie\Permission\Models\Role;

beforeEach(function (): void {
    Filament::setCurrentPanel(Filament::getPanel('admin'));
});

it('registers audit logs in sidebar under user management navigation group', function () {
    $user = User::factory()->create();
    $superAdminRoleName = (string) config('filament-shield.super_admin.name');
    Role::findOrCreate($superAdminRoleName, 'web');
    $user->assignRole($superAdminRoleName);

    $this->actingAs($user);

    $navigation = Filament::getNavigation();
    $userManagementGroup = collect($navigation)->first(fn ($group) => $group->getLabel() === 'User Management');

    expect($userManagementGroup)->not->toBeNull();

    $itemLabels = collect($userManagementGroup->getItems())->map(fn ($item) => $item->getLabel())->all();

    expect($itemLabels)->toContain('Audit Logs');
});

it('can list audit logs records', function () {
    $user = User::factory()->create();
    $superAdminRoleName = (string) config('filament-shield.super_admin.name');
    Role::findOrCreate($superAdminRoleName, 'web');
    $user->assignRole($superAdminRoleName);

    $this->actingAs($user);

    $activity = Activity::create([
        'log_name' => 'default',
        'description' => 'created',
        'event' => 'created',
        'subject_type' => 'App\Models\Operational\TroubleCompany',
        'subject_id' => '12345',
        'causer_type' => User::class,
        'causer_id' => $user->id,
        'properties' => [
            'attributes' => [
                'name' => 'Test Vendor Audit',
                'group_name' => 'Test Group',
            ],
        ],
    ]);

    Livewire::test(ListAuditLogs::class)
        ->assertSuccessful()
        ->assertCanSeeTableRecords([$activity]);
});

it('can view audit log details and attributes', function () {
    $user = User::factory()->create();
    $superAdminRoleName = (string) config('filament-shield.super_admin.name');
    Role::findOrCreate($superAdminRoleName, 'web');
    $user->assignRole($superAdminRoleName);

    $this->actingAs($user);

    $activity = Activity::create([
        'log_name' => 'default',
        'description' => 'updated',
        'event' => 'updated',
        'subject_type' => 'App\Models\Operational\TroubleCompany',
        'subject_id' => '12345',
        'causer_type' => User::class,
        'causer_id' => $user->id,
        'properties' => [
            'old' => [
                'name' => 'Old Vendor Name',
            ],
            'attributes' => [
                'name' => 'New Vendor Name',
            ],
        ],
    ]);

    Livewire::test(ViewAuditLog::class, ['record' => $activity->getKey()])
        ->assertSuccessful()
        ->assertSee('Informasi Aktivitas')
        ->assertSee('Perubahan Data (Nilai Baru)')
        ->assertSee('Data Sebelum Diubah (Nilai Lama)');
});

it('enforces immutability: create and edit are disabled on audit log resource', function () {
    expect(AuditLogResource::canCreate())->toBeFalse();

    $activity = new Activity();
    expect(AuditLogResource::canEdit($activity))->toBeFalse();
    expect(AuditLogResource::canDelete($activity))->toBeFalse();
    expect(AuditLogResource::canDeleteAny())->toBeFalse();
});
