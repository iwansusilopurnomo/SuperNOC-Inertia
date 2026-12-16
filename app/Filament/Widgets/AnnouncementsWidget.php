<?php

namespace App\Filament\Widgets;

use Marcelodelgado\Announcements\Filament\Widgets\AnnouncementsWidget as BaseAnnouncementsWidget;
use Marcelodelgado\Announcements\Models\Announcement;

class AnnouncementsWidget extends BaseAnnouncementsWidget
{
    public static function canView(): bool
    {
        $userId = auth()->id();

        return Announcement::query()
            ->visibleForDashboard()
            ->orderedForDisplay()
            ->whereDoesntHave('users', function ($query) use ($userId): void {
                $query->where('users.id', $userId)
                    ->whereNotNull('announcement_user.dismissed_at');
            })
            ->exists();
    }

    public function dismiss(int $announcementId): void
    {
        parent::dismiss($announcementId);

        $this->js('$wire.$refresh()');
    }
}
