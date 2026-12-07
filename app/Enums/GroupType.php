<?php

namespace App\Enums;

use Filament\Support\Contracts\HasColor;
use Filament\Support\Contracts\HasLabel;

enum GroupType: string implements HasLabel, HasColor
{
    case Cuplu = 'cuplu';
    case DoiFrati = 'doi_frati';
    case DouaSurori = 'doua_surori';
    case Frate = 'frate';
    case Sora = 'sora';
    case Mixt = 'mixt';

    public function getLabel(): string
    {
        return match ($this) {
            self::Cuplu => 'Cuplu',
            self::DoiFrati => 'Frați',
            self::DouaSurori => 'Surori',
            self::Frate => 'Un frate',
            self::Sora => 'O soră',
            self::Mixt => 'Mixt (necăsătoriți)',
        };
    }

    public function getColor(): string
    {
        return match ($this) {
            self::Cuplu => 'success',
            self::DoiFrati => 'info',
            self::DouaSurori => 'danger',
            self::Mixt => 'warning',
            default => 'gray',
        };
    }

    /** @return array<int, string> tipurile de vizitați permise (din config/vizite.php) */
    public function allowedVisiteeTypes(): array
    {
        return config("vizite.compatibility.{$this->value}", []);
    }

    public function canVisit(VisiteeType $type): bool
    {
        return in_array($type->value, $this->allowedVisiteeTypes(), true);
    }
}
