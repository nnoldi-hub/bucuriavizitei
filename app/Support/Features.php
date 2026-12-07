<?php

namespace App\Support;

/** Ce module sunt pornite (vezi config/vizite.php → simple_mode, modules). */
class Features
{
    public static function simple(): bool
    {
        return (bool) config('vizite.simple_mode', true);
    }

    public static function on(string $module): bool
    {
        return (bool) config("vizite.modules.{$module}", ! static::simple());
    }
}
