<?php

namespace App\Filament\Plugins;

use Filament\Panel;
use Marcelodelgado\Announcements\AnnouncementsPlugin as BaseAnnouncementsPlugin;

class CustomAnnouncementsPlugin extends BaseAnnouncementsPlugin
{
    public static function make(): static
    {
        return new static();
    }

    public function register(Panel $panel): void
    {
        $panel->resources([\Marcelodelgado\Announcements\Filament\Resources\AnnouncementResource::class]);
        // Do NOT register the widget here to avoid duplicate widget rendering.
    }
}
