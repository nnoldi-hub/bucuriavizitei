<?php

namespace App\Enums;

use Filament\Support\Contracts\HasLabel;

enum PreferredTime: string implements HasLabel
{
    case Dimineata = 'dimineata';
    case DupaAmiaza = 'dupa_amiaza';
    case Seara = 'seara';
    case Oricand = 'oricand';

    public function getLabel(): string
    {
        return match ($this) {
            self::Dimineata => 'Dimineața',
            self::DupaAmiaza => 'După-amiaza',
            self::Seara => 'Seara',
            self::Oricand => 'Oricând',
        };
    }

    /** Ora sugerată pentru programarea automată. */
    public function suggestedHour(): int
    {
        return match ($this) {
            self::Dimineata => 10,
            self::DupaAmiaza => 15,
            self::Seara => 18,
            self::Oricand => 11,
        };
    }
}
