<?php

namespace App\Enums;

use Filament\Support\Contracts\HasColor;
use Filament\Support\Contracts\HasLabel;

enum Privilege: string implements HasLabel, HasColor
{
    case Batran = 'batran';
    case Slujitor = 'slujitor';

    public function getLabel(): string
    {
        return match ($this) {
            self::Batran => 'Bătrân',
            self::Slujitor => 'Slujitor auxiliar',
        };
    }

    public function getColor(): string
    {
        return match ($this) {
            self::Batran => 'primary',
            self::Slujitor => 'info',
        };
    }
}
