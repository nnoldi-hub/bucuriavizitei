<?php

namespace App\Enums;

use Filament\Support\Contracts\HasIcon;
use Filament\Support\Contracts\HasLabel;

enum NeedType: string implements HasLabel, HasIcon
{
    case Transport = 'transport';
    case Cumparaturi = 'cumparaturi';
    case Treburi = 'treburi';
    case Medical = 'medical';
    case Altul = 'altul';

    public function getLabel(): string
    {
        return match ($this) {
            self::Transport => 'Transport la întruniri',
            self::Cumparaturi => 'Cumpărături',
            self::Treburi => 'Treburi în casă',
            self::Medical => 'Medic / farmacie',
            self::Altul => 'Alt ajutor',
        };
    }

    public function getIcon(): string
    {
        return match ($this) {
            self::Transport => 'heroicon-o-truck',
            self::Cumparaturi => 'heroicon-o-shopping-cart',
            self::Treburi => 'heroicon-o-wrench-screwdriver',
            self::Medical => 'heroicon-o-heart',
            self::Altul => 'heroicon-o-hand-raised',
        };
    }
}
