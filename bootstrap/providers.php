<?php

return [
    App\Providers\AppServiceProvider::class,
    // Filament AdminPanelProvider disabled in supernoc-react so Inertia + React owns web routes cleanly
    // App\Providers\Filament\AdminPanelProvider::class,
];
