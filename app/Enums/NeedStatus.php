<?php

namespace App\Enums;

use Filament\Support\Contracts\HasColor;
use Filament\Support\Contracts\HasLabel;

enum NeedStatus: string implements HasLabel, HasColor
{
    case Deschisa = 'deschisa';
    case InLucru = 'in_lucru';
    case Rezolvata = 'rezolvata';
    case Anulata = 'anulata';

    public function getLabel(): string
    {
        return match ($this) {
            self::Deschisa => 'Deschisă',
            self::InLucru => 'În lucru',
            self::Rezolvata => 'Rezolvată',
            self::Anulata => 'Anulată',
        };
    }

    public function getColor(): string
    {
        return match ($this) {
            self::Deschisa => 'danger',
            self::InLucru => 'warning',
            self::Rezolvata => 'success',
            self::Anulata => 'gray',
        };
    }

    /** @return array<int,string> */
    public static function openValues(): array
    {
        return [self::Deschisa->value, self::InLucru->value];
    }
}
