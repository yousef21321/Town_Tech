<?php

namespace App\Support;

class Phone
{
    /**
     * Normalize an Egyptian mobile number to the local 11-digit format (01xxxxxxxxx).
     * Accepts +201..., 00201..., 201..., or 01... and strips spaces/dashes.
     */
    public static function normalize(?string $raw): string
    {
        $digits = preg_replace('/[^0-9]/', '', (string) $raw) ?? '';
        if (str_starts_with($digits, '0020')) {
            $digits = '0' . substr($digits, 4);
        } elseif (str_starts_with($digits, '20') && strlen($digits) === 12) {
            $digits = '0' . substr($digits, 2);
        }
        return $digits;
    }

    public static function isValidEgyptianMobile(?string $raw): bool
    {
        return (bool) preg_match('/^01[0125][0-9]{8}$/', self::normalize($raw));
    }
}
