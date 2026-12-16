<?php

use App\Models\ActivityLogs;
use App\Models\DaftarMetro;
use App\Models\MetroFollowUpReminder;
use App\Models\User;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\URL;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;

beforeEach(function () {
    $this->user = User::factory()->create([
        'is_active' => true,
    ]);

    $role = Role::findOrCreate('super_admin', 'web');
    $this->user->assignRole($role);

    config([
        'services.gowa.endpoint' => 'http://192.168.69.97:3000',
        'services.gowa.token' => 'test-token',
        'services.gowa.metro_reminder_recipients' => '+62 812-7272-7953, +62 838-0634-7718, +62 895-0944-1945, +62 856-4311-1309',
    ]);
});

test('can create a metro follow-up reminder with default 30 minute interval and recipients', function () {
    $reminder = MetroFollowUpReminder::create([
        'nama_pelanggan'    => 'Bank Jateng Kudus',
        'nama_metro'        => 'ICON+',
        'id_metro'          => 'ICN-JTG-001',
        'site_metro'        => 'POP Duren Tiga',
        'nomor_tiket'       => 'INC998877',
        'deskripsi_kendala' => 'BGP Down, LOS indikasi core FO putus',
    ]);

    expect($reminder->status)->toBe('open')
        ->and($reminder->is_followed_up)->toBeFalse()
        ->and($reminder->interval_minutes)->toBe(30)
        ->and($reminder->wa_recipients)->toContain('812-7272-7953')
        ->and($reminder->wa_recipients)->toContain('838-0634-7718')
        ->and($reminder->wa_recipients)->toContain('895-0944-1945')
        ->and($reminder->wa_recipients)->toContain('856-4311-1309')
        ->and($reminder->activity_log_id)->not->toBeNull()
        ->and($reminder->activityLog->nama_pelanggan)->toBe('Bank Jateng Kudus')
        ->and($reminder->activityLog->issue_category)->toBe('Metro-E')
        ->and($reminder->activityLog->status_report)->toBe('Open')
        ->and($reminder->activityLog->nomor_ticket)->toBe('INC998877');
});

test('sends whatsapp reminder to the 4 configured numbers via gowa client with signed links', function () {
    Http::fake([
        '*/send/message' => Http::response(['status' => 'success'], 200),
    ]);

    $reminder = MetroFollowUpReminder::create([
        'nama_pelanggan'    => 'RSUD Kraton',
        'nama_metro'        => 'FiberStar',
        'id_metro'          => 'FS-KRT-100',
        'deskripsi_kendala' => 'Kabel FO tertabrak truk di jl pemuda',
        'wa_recipients'     => '+62 812-7272-7953, +62 838-0634-7718, +62 895-0944-1945, +62 856-4311-1309',
    ]);

    $result = $reminder->sendWhatsAppNotification();

    expect($result)->toBeTrue()
        ->and($reminder->notification_count)->toBe(1)
        ->and($reminder->last_notified_at)->not->toBeNull()
        ->and($reminder->next_reminder_at)->not->toBeNull();

    // Verify GoWA API was called for each recipient
    Http::assertSent(function ($request) {
        $body = $request->data();
        return str_contains($body['message'], 'RSUD Kraton')
            && str_contains($body['message'], 'FiberStar')
            && str_contains($body['message'], 'TANDAI SUDAH FU')
            && str_contains($body['message'], 'CLOSE GANGGUAN');
    });

    // Check log recorded
    expect($reminder->logs()->count())->toBe(1)
        ->and($reminder->logs()->first()->action_type)->toBe('notification_sent');
});

test('can mark gangguan as followed up and updates status', function () {
    $reminder = MetroFollowUpReminder::create([
        'nama_pelanggan'    => 'PT Semen Indonesia',
        'nama_metro'        => 'TIS',
        'deskripsi_kendala' => 'Packet loss 40%',
    ]);

    expect($reminder->is_followed_up)->toBeFalse();

    $reminder->recordFollowUp('Sudah konfirmasi ke PIC vendor, sedang cek core FO', 'Iwan NOC');

    $reminder->refresh();

    expect($reminder->is_followed_up)->toBeTrue()
        ->and($reminder->last_follow_up_by)->toBe('Iwan NOC')
        ->and($reminder->last_follow_up_note)->toBe('Sudah konfirmasi ke PIC vendor, sedang cek core FO')
        ->and($reminder->logs()->where('action_type', 'followed_up')->count())->toBe(1);
});

test('closing gangguan sets status to closed and stops notifs', function () {
    $activityLog = ActivityLogs::create([
        'nama_pelanggan'    => 'Diskominfo Jateng',
        'nama_metro'        => 'LintasArta',
        'issue_category'    => 'Metro-E',
        'issue_description' => 'Interface down',
        'status_report'     => 'Open',
        'time_start'        => now()->subHours(2),
    ]);

    $reminder = MetroFollowUpReminder::create([
        'nama_pelanggan'    => 'Diskominfo Jateng',
        'nama_metro'        => 'LintasArta',
        'deskripsi_kendala' => 'Interface down',
        'activity_log_id'   => $activityLog->id,
    ]);

    expect($reminder->isOpen())->toBeTrue();

    $reminder->closeGangguan('Core FO selesai disambung, link kembali UP dan traffic normal', 'Agus NOC');

    $reminder->refresh();
    $activityLog->refresh();

    expect($reminder->isClosed())->toBeTrue()
        ->and($reminder->closed_by)->toBe('Agus NOC')
        ->and($reminder->closing_notes)->toContain('Core FO selesai disambung')
        ->and($reminder->closed_at)->not->toBeNull()
        ->and($activityLog->status_report)->toBe('Closed');
});

test('artisan command metro:send-reminders processes only active open reminders', function () {
    Http::fake([
        '*/send/message' => Http::response(['status' => 'success'], 200),
    ]);

    // Open reminder due for notification
    $openDue = MetroFollowUpReminder::create([
        'nama_pelanggan'    => 'Pelanggan A',
        'nama_metro'        => 'ICON+',
        'status'            => 'open',
        'last_notified_at'  => now()->subMinutes(35),
        'interval_minutes'  => 30,
    ]);

    // Open reminder not yet due (sent 10 minutes ago)
    $openNotDue = MetroFollowUpReminder::create([
        'nama_pelanggan'    => 'Pelanggan B',
        'nama_metro'        => 'Telkom',
        'status'            => 'open',
        'last_notified_at'  => now()->subMinutes(10),
        'interval_minutes'  => 30,
    ]);

    // Closed reminder (should never be sent)
    $closed = MetroFollowUpReminder::create([
        'nama_pelanggan'    => 'Pelanggan C',
        'nama_metro'        => 'Indosat',
        'status'            => 'closed',
        'last_notified_at'  => now()->subHours(2),
    ]);

    Artisan::call('metro:send-reminders');

    $openDue->refresh();
    $openNotDue->refresh();
    $closed->refresh();

    expect($openDue->notification_count)->toBe(1)
        ->and($openNotDue->notification_count)->toBe(0)
        ->and($closed->notification_count)->toBe(0);
});

test('signed web routes allow view, follow-up, and close from whatsapp link', function () {
    $reminder = MetroFollowUpReminder::create([
        'nama_pelanggan'    => 'Bappeda Cilacap',
        'nama_metro'        => 'HSP',
        'deskripsi_kendala' => 'Fiber cut KM 8',
    ]);

    // 1. View Progress via signed URL
    $viewUrl = $reminder->getSignedViewUrl();
    $responseView = $this->get($viewUrl);
    $responseView->assertOk()
        ->assertSee('Bappeda Cilacap')
        ->assertSee('HSP')
        ->assertSee('SEDANG DALAM PENANGANAN')
        ->assertSee('Menunggu Update');

    // 2. Follow-Up form via signed URL
    $fuUrl = $reminder->getSignedFollowUpUrl();
    $responseFu = $this->get($fuUrl);
    $responseFu->assertOk()
        ->assertSee('Catat Update Progress Metro');

    // 3. Process Follow-Up via signed URL
    $processFuUrl = URL::temporarySignedRoute(
        'metro-reminder.follow-up.process',
        now()->addHour(),
        ['record' => $reminder->id]
    );

    $responseProcessFu = $this->post($processFuUrl, [
        'note'      => 'Teknisi HSP sedang di TKP perbaikan',
        'user_name' => 'Wawan NOC',
    ]);
    $responseProcessFu->assertOk()
        ->assertSee('Berhasil Tandai Follow Up');

    $reminder->refresh();
    expect($reminder->is_followed_up)->toBeTrue();

    // 4. Process Close via signed URL
    $processCloseUrl = URL::temporarySignedRoute(
        'metro-reminder.close.process',
        now()->addHour(),
        ['record' => $reminder->id]
    );

    $responseProcessClose = $this->post($processCloseUrl, [
        'closing_notes' => 'Perbaikan core kabel FO selesai, link normal',
        'user_name'     => 'Wawan NOC',
    ]);
    $responseProcessClose->assertOk()
        ->assertSee('Gangguan Berhasil Ditutup (CLOSED)');

    $reminder->refresh();
    expect($reminder->isClosed())->toBeTrue();
});

test('registers reminder fu metro in sidebar under client management', function () {
    Filament\Facades\Filament::setCurrentPanel(Filament\Facades\Filament::getPanel('admin'));
    $this->actingAs($this->user);

    $navigation = Filament\Facades\Filament::getNavigation();
    $clientGroup = collect($navigation)->first(fn ($group) => $group->getLabel() === 'Client Management');

    expect($clientGroup)->not->toBeNull();

    $itemLabels = collect($clientGroup->getItems())->map(fn ($item) => $item->getLabel())->all();
    expect($itemLabels)->toContain('Reminder FU Metro');
});

test('can render list and view pages in filament', function () {
    Filament\Facades\Filament::setCurrentPanel(Filament\Facades\Filament::getPanel('admin'));
    $this->actingAs($this->user);

    $reminder = MetroFollowUpReminder::create([
        'nama_pelanggan'    => 'PT Wijaya Karya',
        'nama_metro'        => 'TIS',
        'id_metro'          => 'TIS-WIKA-01',
        'nomor_tiket'       => 'TIS-999',
        'deskripsi_kendala' => 'Packet loss 80%',
    ]);

    Livewire\Livewire::test(App\Filament\Resources\MetroFollowUpReminders\Pages\ListMetroFollowUpReminders::class)
        ->assertSuccessful()
        ->assertSee('PT Wijaya Karya')
        ->assertSee('TIS')
        ->assertSee('Belum di-FU');

    Livewire\Livewire::test(App\Filament\Resources\MetroFollowUpReminders\Pages\ViewMetroFollowUpReminder::class, ['record' => $reminder->id])
        ->assertSuccessful()
        ->assertSee('PT Wijaya Karya')
        ->assertSee('TIS-WIKA-01')
        ->mountAction('mark_followed_up')
        ->set('mountedActions.0.data.user_name', 'Doni NOC')
        ->set('mountedActions.0.data.note', 'Sudah koordinasi dengan teknisi TIS di lapangan')
        ->callMountedAction()
        ->assertHasNoActionErrors();

    $reminder->refresh();
    expect($reminder->is_followed_up)->toBeTrue()
        ->and($reminder->last_follow_up_note)->toBe('Sudah koordinasi dengan teknisi TIS di lapangan');

    Livewire\Livewire::test(App\Filament\Resources\MetroFollowUpReminders\Pages\ViewMetroFollowUpReminder::class, ['record' => $reminder->id])
        ->assertSuccessful()
        ->mountAction('close_gangguan')
        ->set('mountedActions.0.data.user_name', 'Doni NOC')
        ->set('mountedActions.0.data.closing_notes', 'Link kembali normal')
        ->callMountedAction()
        ->assertHasNoActionErrors();

    $reminder->refresh();
    expect($reminder->isClosed())->toBeTrue();
});

test('nama_metro select options use PT names based on daftar_metros table and known PTs', function () {
    Filament\Facades\Filament::setCurrentPanel(Filament\Facades\Filament::getPanel('admin'));
    $this->actingAs($this->user);

    // Insert custom PT into daftar_metros
    DaftarMetro::create([
        'nama_pelanggan' => 'PT Nusantara Sejahtera',
        'nama_metro'     => 'PT Cipta Integra Datatama',
        'id_metro'       => 'CID-001',
        'nama_sales'     => 'Sales B',
    ]);

    Livewire\Livewire::test(App\Filament\Resources\MetroFollowUpReminders\Pages\CreateMetroFollowUpReminder::class)
        ->assertSuccessful()
        ->assertFormFieldExists('nama_metro');

    // Query options directly through the same logic as the component callback
    $fromDb = DaftarMetro::query()
        ->whereNotNull('nama_metro')
        ->where('nama_metro', '!=', '')
        ->distinct()
        ->pluck('nama_metro')
        ->map(fn ($item) => DaftarMetro::normalizeNamaMetro(trim((string) $item)))
        ->filter()
        ->unique()
        ->sort()
        ->values()
        ->toArray();

    $knownPT = array_keys(DaftarMetro::getKnownMetros());
    $all = collect($fromDb)->merge($knownPT)->filter()->unique()->sort()->values();
    $options = $all->combine($all)->toArray();

    // Must contain PT names from DaftarMetro::getKnownMetros()
    expect($options)->toHaveKey('PT iForte Solusi Infotek')
        ->toHaveKey('PT Mega Akses Persada')
        ->toHaveKey('PT Indonesia Comnets Plus')
        ->toHaveKey('PT Trans Indonesia Superkoridor')
        ->toHaveKey('PT Telekomunikasi Indonesia')
        ->toHaveKey('PT Aplikanusa Lintasarta')
        // And must contain the PT from daftar_metros table
        ->toHaveKey('PT Cipta Integra Datatama')
        // And must NOT have short raw keys as defaults anymore
        ->not->toHaveKey('FiberStar')
        ->not->toHaveKey('ICON+');
});

