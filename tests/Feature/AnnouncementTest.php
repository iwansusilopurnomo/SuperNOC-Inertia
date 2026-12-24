<?php

use App\Models\Announcement;
use App\Models\User;
use Inertia\Testing\AssertableInertia as Assert;
use Spatie\Permission\Models\Role;

it('allows super_admin to manage announcements and shows popup on dashboard until read', function () {
    $superAdminRole = Role::firstOrCreate(['name' => 'super_admin', 'guard_name' => 'web']);
    $admin = User::factory()->create();
    $admin->assignRole($superAdminRole);

    $viewer = User::factory()->create();

    $this->actingAs($admin)
        ->post('/admin/announcements', [
            'title' => 'Update v2.5',
            'version' => 'v2.5',
            'type' => 'feature',
            'content' => "Fitur baru kalender\nPerbaikan pagination mobile",
            'is_active' => true,
            'show_as_popup' => true,
            'published_at' => now('Asia/Jakarta')->toDateString(),
        ])
        ->assertRedirect();

    $announcement = Announcement::where('title', 'Update v2.5')->firstOrFail();

    $this->actingAs($admin)
        ->get('/admin/announcements')
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('Admin/Announcements')
            ->has('records.data', 1)
        );

    $this->actingAs($viewer)
        ->get('/admin/announcements')
        ->assertForbidden();

    $this->actingAs($viewer)
        ->get('/')
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('Dashboard')
            ->has('unreadAnnouncements', 1)
            ->where('unreadAnnouncements.0.id', $announcement->id)
        );

    $this->actingAs($viewer)
        ->post("/announcements/{$announcement->id}/read")
        ->assertRedirect();

    $this->actingAs($viewer)
        ->get('/')
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('Dashboard')
            ->has('unreadAnnouncements', 0)
        );
});
