<?php

use App\Enums\Operational\TroubleCategory;
use App\Filament\Operational\Resources\TroubleCompanies\Pages\CreateTroubleCompany;
use App\Filament\Operational\Resources\TroubleCompanies\Pages\EditTroubleCompany;
use App\Filament\Operational\Resources\TroubleCompanies\TroubleCompanyResource;
use App\Filament\Operational\Resources\TroubleContacts\TroubleContactResource;
use App\Models\Operational\TroubleCompany;
use App\Models\Operational\TroubleContact;
use App\Models\Operational\TroubleProcedure;
use Spatie\Permission\Models\Role;
use App\Models\User;
use Filament\Facades\Filament;
use Livewire\Livewire;

beforeEach(function (): void {
    Filament::setCurrentPanel(Filament::getCurrentOrDefaultPanel());
});

it('creates company with contacts and procedures from a single form', function () {
    $user = User::factory()->create();
    $superAdminRoleName = (string) config('filament-shield.super_admin.name');

    Role::findOrCreate($superAdminRoleName, 'web');
    $user->assignRole($superAdminRoleName);

    $this->actingAs($user);

    Livewire::test(CreateTroubleCompany::class)
        ->fillForm([
            'category' => TroubleCategory::IpTransit->value,
            'name' => 'Telkom Indonesia',
            'group_name' => 'WA Group NOC Telkom',
            'phone_items' => [
                ['value' => '081234567890', 'name' => 'Budi', 'title' => 'NOC Lead'],
            ],
            'email_items' => [
                ['value' => 'noc@telkom.example', 'name' => 'NOC Desk', 'title' => 'Support'],
            ],
            'portal_items' => [
                ['value' => 'https://portal.telkom.example', 'name' => 'Ticketing Portal', 'title' => 'Web Portal'],
            ],
            'procedures' => [
                [
                    'title' => 'Cek session upstream',
                    'description' => 'Login ke router dan cek session BGP.',
                ],
                [
                    'title' => 'Eskalasi ke NOC',
                    'description' => 'Hubungi NOC partner bila gagal.',
                ],
            ],
        ])
        ->call('create')
        ->assertHasNoFormErrors();

    $company = TroubleCompany::query()
        ->where('name', 'Telkom Indonesia')
        ->firstOrFail();

    expect($company->category)->toBe(TroubleCategory::IpTransit)
        ->and($company->group_name)->toBe('WA Group NOC Telkom');

    $contacts = TroubleContact::query()
        ->where('company_id', $company->getKey())
        ->get();

    expect($contacts)->toHaveCount(3);

    $phoneContact = $contacts->firstWhere('type', 'phone');
    expect($phoneContact->category)->toBe(TroubleCategory::IpTransit)
        ->and($phoneContact->company)->toBe('Telkom Indonesia')
        ->and($phoneContact->name)->toBe('Budi')
        ->and($phoneContact->contact_category)->toBe('NOC Lead')
        ->and($phoneContact->getPhoneDisplayAttribute())->toBe('081234567890');

    $emailContact = $contacts->firstWhere('type', 'email');
    expect($emailContact->category)->toBe(TroubleCategory::IpTransit)
        ->and($emailContact->company)->toBe('Telkom Indonesia')
        ->and($emailContact->name)->toBe('NOC Desk')
        ->and($emailContact->getEmailDisplayAttribute())->toBe('noc@telkom.example');

    $portalContact = $contacts->firstWhere('type', 'portal');
    expect($portalContact->category)->toBe(TroubleCategory::IpTransit)
        ->and($portalContact->company)->toBe('Telkom Indonesia')
        ->and($portalContact->getPortalLinkDisplayAttribute())->toBe('https://portal.telkom.example');

    $procedures = TroubleProcedure::query()
        ->where('company_id', $company->getKey())
        ->orderBy('sort_order')
        ->get();

    expect($procedures->pluck('title')->all())
        ->toBe(['Cek session upstream', 'Eskalasi ke NOC'])
        ->and($procedures->pluck('sort_order')->all())
        ->toBe([1, 2]);
});

it('keeps legacy standalone contacts readable and syncs them when linked', function () {
    $company = TroubleCompany::query()->create([
        'category' => TroubleCategory::Metro,
        'name' => 'Indosat Ooredoo',
    ]);

    $contact = TroubleContact::query()->create([
        'category' => TroubleCategory::Metro,
        'company' => 'Indosat Ooredoo',
        'phone' => ['0215550001'],
    ]);

    $contact->troubleCompany()->associate($company);
    $contact->save();
    $contact->refresh();

    expect($contact->company_id)->toBe($company->getKey())
        ->and($contact->category)->toBe(TroubleCategory::Metro)
        ->and($contact->company)->toBe('Indosat Ooredoo');
});

it('does not create phantom records when saving an edit without contacts or procedures', function () {
    $user = User::factory()->create();
    $superAdminRoleName = (string) config('filament-shield.super_admin.name');

    Role::findOrCreate($superAdminRoleName, 'web');
    $user->assignRole($superAdminRoleName);

    $this->actingAs($user);

    $company = TroubleCompany::query()->create([
        'category' => TroubleCategory::Cdn,
        'name' => 'Cloudflare Indonesia',
    ]);

    Livewire::test(EditTroubleCompany::class, ['record' => $company->getKey()])
        ->call('save')
        ->assertHasNoFormErrors();

    expect($company->contacts()->count())->toBe(0)
        ->and($company->procedures()->count())->toBe(0);
});

it('does not register the contact resource as its own navigation menu', function () {
    expect(TroubleContactResource::shouldRegisterNavigation())->toBeFalse()
        ->and(TroubleCompanyResource::shouldRegisterNavigation())->toBeTrue();
});
