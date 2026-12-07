<?php

namespace App\Enums;

use Filament\Support\Contracts\HasLabel;

enum Gender: string implements HasLabel
{
    case Frate = 'M';
    case Sora = 'F';

    public function getLabel(): string
    {
        return match ($this) {
            self::Frate => 'Frate',
            self::Sora => 'Soră',
        };
    }

    /** Acceptă: M, F, frate, sora, soră, b, m, f, masculin, feminin */
    public static function fromText(?string $value): ?self
    {
        $v = mb_strtolower(trim((string) $value));
        $v = strtr($v, ['ă' => 'a', 'â' => 'a', 'î' => 'i', 'ș' => 's', 'ş' => 's', 'ț' => 't', 'ţ' => 't']);

        return match (true) {
            in_array($v, ['m', 'b', 'frate', 'fr', 'fr.', 'masculin', 'barbat'], true) => self::Frate,
            in_array($v, ['f', 'sora', 'sr', 'sr.', 'feminin', 'femeie'], true) => self::Sora,
            default => null,
        };
    }
}
