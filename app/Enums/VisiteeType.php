<?php

namespace App\Enums;

use Filament\Support\Contracts\HasColor;
use Filament\Support\Contracts\HasLabel;

enum VisiteeType: string implements HasLabel, HasColor
{
    case Frate = 'frate';
    case Sora = 'sora';
    case Familie = 'familie';

    public function getLabel(): string
    {
        return match ($this) {
            self::Frate => 'Frate în vârstă',
            self::Sora => 'Soră în vârstă',
            self::Familie => 'Familie',
        };
    }

    public function getColor(): string
    {
        return match ($this) {
            self::Frate => 'info',
            self::Sora => 'danger',
            self::Familie => 'success',
        };
    }
}
