<?php

namespace App\Support;

class Phone
{
    /**
     * Număr pentru wa.me: doar cifre, cu prefix de țară.
     * 0740 123 456 → 40740123456 ; +40 740… → 40740… ; 0049… → 49…
     */
    public static function forWhatsApp(?string $phone): ?string
    {
        $phone = trim((string) $phone);
        if ($phone === '') {
            return null;
        }

        // dacă sunt mai multe numere („0740…/0754…”), îl luăm pe primul
        $phone = preg_split('/[\/,;]/', $phone)[0];
        $digits = preg_replace('/\D+/', '', $phone);

        if (str_starts_with($digits, '00')) {
            $digits = substr($digits, 2);
        } elseif (str_starts_with($digits, '0')) {
            $digits = '40'.substr($digits, 1); // România
        }

        return strlen($digits) >= 10 ? $digits : null;
    }

    public static function forTel(?string $phone): ?string
    {
        $wa = static::forWhatsApp($phone);

        return $wa ? '+'.$wa : null;
    }
}
