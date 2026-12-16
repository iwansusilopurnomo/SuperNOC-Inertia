<?php

use App\Filament\Resources\Emails\Pages\CreateEmail;
use App\Filament\Resources\Emails\Pages\EditEmail;
use App\Filament\Resources\Emails\Pages\ListEmails;
use App\Filament\Resources\Emails\Pages\ViewEmail;
use App\Models\DaftarMetro;
use App\Models\Email;
use App\Models\User;
use Filament\Facades\Filament;
use Livewire\Livewire;
use Spatie\Permission\Models\Role;

beforeEach(function (): void {
    Filament::setCurrentPanel(Filament::getPanel('admin'));
});

function getSuperAdminUser(): User
{
    $user = User::factory()->create();
    $superAdminRoleName = (string) config('filament-shield.super_admin.name', 'super_admin');
    Role::findOrCreate($superAdminRoleName, 'web');
    $user->assignRole($superAdminRoleName);

    return $user;
}

it('registers email in sidebar under client management navigation group', function () {
    $user = getSuperAdminUser();
    $this->actingAs($user);

    $navigation = Filament::getNavigation();
    $clientManagementGroup = collect($navigation)->first(fn ($group) => $group->getLabel() === 'Client Management');

    expect($clientManagementGroup)->not->toBeNull();

    $itemLabels = collect($clientManagementGroup->getItems())->map(fn ($item) => $item->getLabel())->all();
    expect($itemLabels)->toContain('Email');
});

it('can render list emails page', function () {
    $user = getSuperAdminUser();
    $this->actingAs($user);

    Email::create([
        'nama_metro' => 'FiberStar',
        'id_metro' => 'FS-001',
        'nama_pelanggan' => 'PT Sumber Makmur',
        'email_penerima' => 'noc@fiberstar.co.id',
        'cc_email' => ['support@fiberstar.co.id', 'ops@domain.com'],
        'judul_email' => '[Trouble Ticket] Gangguan Link FiberStar',
        'deskripsi_email' => '<p>Mohon pengecekan link down</p>',
    ]);

    Livewire::test(ListEmails::class)
        ->assertSuccessful()
        ->assertSee('FiberStar')
        ->assertSee('FS-001')
        ->assertSee('PT Sumber Makmur')
        ->assertSee('noc@fiberstar.co.id');
});

it('can render create email page with all form fields', function () {
    $user = getSuperAdminUser();
    $this->actingAs($user);

    DaftarMetro::create([
        'nama_metro' => 'FiberStar',
        'id_metro' => 'FS-TEST-99',
        'nama_pelanggan' => 'Pelanggan Uji Coba',
        'site_metro' => 'Site A',
        'kapasitas_metro' => '100 Mbps',
    ]);

    Livewire::test(CreateEmail::class)
        ->assertSuccessful()
        ->assertFormFieldExists('nama_metro')
        ->assertFormFieldExists('id_metro')
        ->assertFormFieldExists('nama_pelanggan')
        ->assertFormFieldExists('email_penerima')
        ->assertFormFieldExists('cc_email')
        ->assertFormFieldExists('judul_email')
        ->assertFormFieldExists('deskripsi_email')
        ->assertFormFieldExists('signature');
});

it('can create a new email record', function () {
    $user = getSuperAdminUser();
    $this->actingAs($user);

    $metro = DaftarMetro::create([
        'nama_metro' => 'ICON+',
        'id_metro' => 'ICON-TEST-123',
        'nama_pelanggan' => 'Pelanggan Alpha',
        'status_metro' => 'aktif',
    ]);

    Livewire::test(CreateEmail::class)
        ->fillForm([
            'nama_metro' => 'ICON+',
            'id_metro' => 'ICON-TEST-123',
            'nama_pelanggan' => 'Pelanggan Alpha',
            'email_penerima' => 'helpdesk@iconpln.co.id',
            'cc_email' => ['escalation@iconpln.co.id', 'noc@company.com'],
            'judul_email' => '[High Latency] Metro ICON+ Pelanggan Alpha',
            'deskripsi_email' => '<p>Terjadi lonjakan latency pada link metro ID ICON-TEST-123.</p><p><img src="/storage/test.png" /></p>',
        ])
        ->call('create')
        ->assertHasNoFormErrors();

    $this->assertDatabaseHas('emails', [
        'nama_metro' => 'ICON+',
        'id_metro' => 'ICON-TEST-123',
        'nama_pelanggan' => 'Pelanggan Alpha',
        'email_penerima' => 'helpdesk@iconpln.co.id',
        'judul_email' => '[High Latency] Metro ICON+ Pelanggan Alpha',
    ]);

    $created = Email::where('email_penerima', 'helpdesk@iconpln.co.id')->first();
    expect($created)->not->toBeNull();
    expect($created->cc_email)->toBe(['escalation@iconpln.co.id', 'noc@company.com']);
});

it('can render view and edit email pages', function () {
    $user = getSuperAdminUser();
    $this->actingAs($user);

    $email = Email::create([
        'nama_metro' => 'FiberStar',
        'id_metro' => 'FS-888',
        'nama_pelanggan' => 'Pelanggan Beta',
        'email_penerima' => 'noc@fiberstar.co.id',
        'cc_email' => ['cc@fiberstar.co.id'],
        'judul_email' => 'Pengecekan Redaman Kabel',
        'deskripsi_email' => '<p>Hasil ukur OPM menunjukkan -28 dBm</p>',
    ]);

    Livewire::test(ViewEmail::class, ['record' => $email->id])
        ->assertSuccessful()
        ->assertSee('FiberStar')
        ->assertSee('FS-888')
        ->assertSee('Pelanggan Beta')
        ->assertSee('noc@fiberstar.co.id')
        ->assertSee('Pengecekan Redaman Kabel');

    Livewire::test(EditEmail::class, ['record' => $email->id])
        ->assertSuccessful()
        ->assertFormSet([
            'nama_metro' => 'FiberStar',
            'id_metro' => 'FS-888',
            'nama_pelanggan' => 'Pelanggan Beta',
            'email_penerima' => 'noc@fiberstar.co.id',
            'judul_email' => 'Pengecekan Redaman Kabel',
        ]);
});

it('automatically fills nama_pelanggan when id_metro is selected', function () {
    $user = getSuperAdminUser();
    $this->actingAs($user);

    $metro = DaftarMetro::create([
        'nama_metro' => 'FiberStar',
        'id_metro' => 'FS-AUTO-1',
        'nama_pelanggan' => 'PT Mitra Sejahtera',
    ]);

    Livewire::test(CreateEmail::class)
        ->fillForm([
            'nama_metro' => 'FiberStar',
            'id_metro' => 'FS-AUTO-1',
        ])
        ->assertFormSet([
            'nama_pelanggan' => 'PT Mitra Sejahtera',
        ]);
});

it('can send email action and update status to sent', function () {
    $user = getSuperAdminUser();
    $this->actingAs($user);

    $email = Email::create([
        'nama_metro' => 'FiberStar',
        'id_metro' => 'FS-777',
        'nama_pelanggan' => 'Pelanggan Gamma',
        'email_penerima' => 'target@example.com',
        'cc_email' => ['cc@example.com'],
        'judul_email' => 'Notifikasi Pemeliharaan Jaringan',
        'deskripsi_email' => '<p>Pemberitahuan maintenance</p>',
        'status' => 'draft',
    ]);

    Livewire::test(ListEmails::class)
        ->callTableAction('sendEmail', $email)
        ->assertHasNoTableActionErrors();

    $email->refresh();
    expect($email->status)->toBe('sent');
    expect($email->sent_at)->not->toBeNull();
});
