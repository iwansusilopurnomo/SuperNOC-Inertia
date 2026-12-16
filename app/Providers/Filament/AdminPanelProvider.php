<?php

namespace App\Providers\Filament;

use App\Filament\Plugins\CustomAnnouncementsPlugin;
use App\Filament\Widgets\AnnouncementsWidget;
use App\Filament\Widgets\CustomAccountWidget;
use App\Filament\Widgets\InventoryOverview;
use App\Filament\Widgets\PerangkatKategoriChart;
use App\Filament\Widgets\PerangkatStatusChart;
use Caresome\FilamentAuthDesigner\AuthDesignerPlugin;
use Caresome\FilamentAuthDesigner\Data\AuthPageConfig;
use Caresome\FilamentAuthDesigner\Enums\MediaPosition;
use Filament\FontProviders\GoogleFontProvider;
use Filament\Http\Middleware\Authenticate;
use Filament\Http\Middleware\AuthenticateSession;
use Filament\Http\Middleware\DisableBladeIconComponents;
use Filament\Http\Middleware\DispatchServingFilamentEvent;
use App\Filament\Pages\Dashboard;
use Filament\Navigation\NavigationGroup;
use Filament\Panel;
use Filament\PanelProvider;
use Filament\Support\Colors\Color;
use Filament\Support\Enums\Platform;
use Illuminate\Cookie\Middleware\AddQueuedCookiesToResponse;
use Illuminate\Cookie\Middleware\EncryptCookies;
use Illuminate\Foundation\Http\Middleware\PreventRequestForgery;
use Illuminate\Routing\Middleware\SubstituteBindings;
use Illuminate\Session\Middleware\StartSession;
use Illuminate\View\Middleware\ShareErrorsFromSession;
// use Swis\Filament\Backgrounds\FilamentBackgroundsPlugin;
// use Swis\Filament\Backgrounds\ImageProviders\MyImages;
// use Illuminate\Support\Facades\Auth;

class AdminPanelProvider extends PanelProvider
{
    protected static ?string $recordTitleAttribute = 'title';
    public function panel(Panel $panel): Panel
    {
        return $panel
            ->default()
            ->id('admin')
            ->path('')
            ->login()
            ->profile()
            ->spa()
            ->spaUrlExceptions([
                '*/print-*',
                '*/download-*',
                '*/preview*',
                '*/order-barang/*',
                '*/form-permintaan-barang*',
                '*/attachments/*',
                '*/approval/*',
                '*/metro-reminder/*',
            ])
            ->brandName('SuperNOC')
            ->favicon(asset('images/cut-logo.png'))
            // ->brandLogo(asset('images/logo-global.png'))
            ->brandLogoHeight('3rem')
            ->maxContentWidth('full')
            ->sidebarWidth('250px')
            ->collapsibleNavigationGroups()
            ->navigationGroups([
                NavigationGroup::make('Client Management'),
                NavigationGroup::make('Data Center'),
                NavigationGroup::make('Data Inventory'),
                NavigationGroup::make('Request List'),
                NavigationGroup::make('Support'),
                NavigationGroup::make('User Management')
                    ->collapsed(),
            ])
            ->sidebarCollapsibleOnDesktop()
            ->sidebarFullyCollapsibleOnDesktop()
            ->font('Google Sans Flex', provider: GoogleFontProvider::class)
            ->colors([
                'primary' => Color::Blue,
            ])
            // ->navigationItems([
            //     NavigationItem::make('Laravel Pulse')
            //         ->url('/pulse')
            //         ->icon('heroicon-o-signal')
            //         ->group('Monitoring')
            //         ->sort(99),
            // ])
            ->plugins([
                // FilamentBackgroundsPlugin::make()
                // ->imageProvider(
                //     MyImages::make()
                //         ->directory('images/swisnl')
                // ),
                AuthDesignerPlugin::make()
                ->login(fn (AuthPageConfig $config) => $config
                    ->media(asset('images/tanjunglesung.JPG'))
                    ->mediaPosition(MediaPosition::Left)
                    ->mediaSize('70%')
                    ->themeToggle()
                    ->blur(0)
                ),
                CustomAnnouncementsPlugin::make(),
                \BezhanSalleh\FilamentShield\FilamentShieldPlugin::make()
                ->navigationGroup('User Management')
                ->navigationLabel('Roles')
                ->navigationSort(4)
                ->modelLabel('Roles')
                ->pluralModelLabel('Daftar Roles'),
            ])
            ->globalSearchKeyBindings(['command+k', 'ctrl+k'])
            ->globalSearchFieldSuffix(fn (): ?string => match (Platform::detect()) {
                Platform::Windows, Platform::Linux => 'CTRL+K',
                Platform::Mac => '⌘K',
                default => null,
            })
            ->discoverResources(in: app_path('Filament/Resources'), for: 'App\Filament\Resources')
            ->discoverResources(in: app_path('Filament/Operational/Resources'), for: 'App\Filament\Operational\Resources')
            ->discoverPages(in: app_path('Filament/Pages'), for: 'App\Filament\Pages')
            ->pages([
                Dashboard::class,
            ])
            // ->navigationItems([
            //     NavigationItem::make('OPS Portal')
            //         ->url('/external/sso/ops-redirect')
            //         ->openUrlInNewTab()
            //         ->icon('heroicon-o-link')
            //         ->group('Client Management')
            //         ->sort(10),
            // ])
            ->widgets([
                CustomAccountWidget::class,
                AnnouncementsWidget::class,
                InventoryOverview::class,
                PerangkatStatusChart::class,
                PerangkatKategoriChart::class,
                // FilamentInfoWidget::class,
            ])
            ->middleware([
                EncryptCookies::class,
                AddQueuedCookiesToResponse::class,
                StartSession::class,
                AuthenticateSession::class,
                ShareErrorsFromSession::class,
                PreventRequestForgery::class,
                SubstituteBindings::class,
                DisableBladeIconComponents::class,
                DispatchServingFilamentEvent::class,
            ])
            ->authMiddleware([
                Authenticate::class,
            ]);
    }
}
