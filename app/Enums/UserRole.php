<?php

namespace App\Enums;

use Filament\Support\Contracts\HasLabel;

enum UserRole: string implements HasLabel
{
    case Admin = 'admin';
    case Coordonator = 'coordonator';
    case Supraveghetor = 'supraveghetor';
    case Voluntar = 'voluntar';

    public function getLabel(): string
    {
        return match ($this) {
            self::Admin => 'Administrator',
            self::Coordonator => 'Coordonator vizite',
            self::Supraveghetor => 'Supraveghetor, asistent, bătrân sau slujitor (grupă)',
            self::Voluntar => 'Frate voluntar',
        };
    }
}
