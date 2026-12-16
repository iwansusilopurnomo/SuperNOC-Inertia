<?php

namespace App\Enums\Operational;

use Filament\Support\Contracts\HasColor;
use Filament\Support\Contracts\HasDescription;
use Filament\Support\Contracts\HasIcon;
use Filament\Support\Contracts\HasLabel;

enum TroubleCategory: string implements HasColor, HasDescription, HasIcon, HasLabel
{
    case IpTransit = 'IP_TRANSIT';
    case Iplc = 'IPLC';
    case Metro = 'METRO';
    case Cdn = 'CDN';
    case Ix = 'IX';

    public function getLabel(): string
    {
        return match ($this) {
            self::IpTransit => 'IP Transit',
            self::Iplc => 'IPLC',
            self::Metro => 'Metro',
            self::Cdn => 'CDN',
            self::Ix => 'IX',
        };
    }

    public function getColor(): string
    {
        return match ($this) {
            self::IpTransit => 'info',
            self::Iplc => 'success',
            self::Metro => 'warning',
            self::Cdn => 'danger',
            self::Ix => 'primary',
        };
    }

    public function getIcon(): string
    {
        return match ($this) {
            self::IpTransit => 'tabler-world',
            self::Iplc => 'tabler-cable',
            self::Metro => 'tabler-building-broadcast-tower',
            self::Cdn => 'tabler-server',
            self::Ix => 'tabler-arrows-cross',
        };
    }

    public function getDescription(): string
    {
        return match ($this) {
            self::IpTransit => 'Prosedur gangguan IP Transit',
            self::Iplc => 'Prosedur gangguan IPLC',
            self::Metro => 'Prosedur gangguan Metro Ethernet',
            self::Cdn => 'Prosedur gangguan CDN',
            self::Ix => 'Prosedur gangguan Internet Exchange',
        };
    }
}
