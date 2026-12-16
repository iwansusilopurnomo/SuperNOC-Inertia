<?php

namespace App\Filament\Widgets;

use Filament\Widgets\AccountWidget as BaseAccountWidget;
use Illuminate\Support\Carbon;

class CustomAccountWidget extends BaseAccountWidget
{
    protected static ?int $sort = -10;

    protected int | string | array $columnSpan = 'full';

    protected string $view = 'filament.widgets.custom-account-widget';

    public function getGreeting(): string
    {
        $hour = Carbon::now('Asia/Jakarta')->hour;

        if ($hour >= 4 && $hour < 11) {
            return 'Selamat Pagi';
        }
        if ($hour >= 11 && $hour < 15) {
            return 'Selamat Siang';
        }
        if ($hour >= 15 && $hour < 18) {
            return 'Selamat Sore';
        }

        return 'Selamat Malam';
    }

    public function getFormattedDate(): string
    {
        return Carbon::now('Asia/Jakarta')->translatedFormat('l, d F Y');
    }

    public function getCurrentTime(): string
    {
        return Carbon::now('Asia/Jakarta')->format('H:i') . ' WIB';
    }

    protected function getViewData(): array
    {
        return [
            'greeting' => $this->getGreeting(),
            'formattedDate' => $this->getFormattedDate(),
            'currentTime' => $this->getCurrentTime(),
        ];
    }
}