<?php

namespace App\Enums;

use Filament\Support\Contracts\HasColor;
use Filament\Support\Contracts\HasLabel;

enum VisitStatus: string implements HasLabel, HasColor
{
    case Programata = 'programata';
    case Efectuata = 'efectuata';
    case NuAFostAcasa = 'nu_a_fost_acasa';
    case Reprogramata = 'reprogramata';
    case Anulata = 'anulata';
    case NuPotAjunge = 'nu_pot';

    public function getLabel(): string
    {
        return match ($this) {
            self::Programata => 'Programată',
            self::Efectuata => 'Efectuată',
            self::NuAFostAcasa => 'Nu a fost acasă',
            self::Reprogramata => 'Reprogramată',
            self::Anulata => 'Anulată',
            self::NuPotAjunge => 'Echipa nu poate ajunge',
        };
    }

    public function getColor(): string
    {
        return match ($this) {
            self::Programata => 'info',
            self::Efectuata => 'success',
            self::NuAFostAcasa => 'warning',
            self::Reprogramata => 'gray',
            self::Anulata => 'danger',
            self::NuPotAjunge => 'danger',
        };
    }
}
