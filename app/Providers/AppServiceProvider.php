<?php

namespace App\Providers;

use App\Auth\ActiveEloquentUserProvider;
use App\Listeners\UpdateLastLoginAt;
use Illuminate\Auth\Events\Login;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        Auth::provider('active_eloquent', function ($app, array $config) {
            return new ActiveEloquentUserProvider($app['hash']->driver(), $config['model']);
        });
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        if ($this->app->runningInConsole() && ! $this->app->runningUnitTests()) {
            if (config('app.url')) {
                \Illuminate\Support\Facades\URL::forceRootUrl(config('app.url'));
            }

            if (str_starts_with(config('app.url') ?? '', 'https://')) {
                \Illuminate\Support\Facades\URL::forceScheme('https');
            }
        }

        Event::listen(
            Login::class,
            UpdateLastLoginAt::class
        );

        Gate::before(function ($user, $ability) {
            return (method_exists($user, 'hasRole') && $user->hasRole('super_admin')) ? true : null;
        });

        Gate::define('manage-announcements', function ($user): bool {
            return method_exists($user, 'hasRole') && $user->hasRole('super_admin');
        });

        \App\Models\PurchaseOrder::observe(\App\Observers\PurchaseOrderObserver::class);

        // if (class_exists(\Filament\Support\Facades\FilamentAsset::class)) {
        //     \Filament\Support\Facades\FilamentAsset::register([
        //         \Filament\Support\Assets\Css::make('filament-scrollbar')->relativePublicPath('css/filament-scrollbar.css'),
        //     ], 'app');
        // }
    }
}