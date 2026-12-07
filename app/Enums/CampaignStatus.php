<?php

namespace App\Enums;

use Filament\Support\Contracts\HasColor;
use Filament\Support\Contracts\HasLabel;

enum CampaignStatus: string implements HasLabel, HasColor
{
    case Ciorna = 'ciorna';
    case Publicata = 'publicata';
    case Inchisa = 'inchisa';

    public function getLabel(): string
    {
        return match ($this) {
            self::Ciorna => 'Ciornă',
            self::Publicata => 'Publicată',
            self::Inchisa => 'Închisă',
        };
    }

    public function getColor(): string
    {
        return match ($this) {
            self::Ciorna => 'gray',
            self::Publicata => 'success',
            self::Inchisa => 'danger',
        };
    }
}
