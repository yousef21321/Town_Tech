<?php

namespace App\Support;

/**
 * Money is stored as DECIMAL(10,2) in EGP and calculated as integer piasters.
 */
class Money
{
    public static function toPiasters(int|float|string|null $value): int
    {
        if ($value === null || $value === '') {
            return 0;
        }
        return (int) round(((float) $value) * 100);
    }

    public static function fromPiasters(int $piasters): string
    {
        return number_format($piasters / 100, 2, '.', '');
    }

    public static function decimal(int|float|string|null $value): string
    {
        return self::fromPiasters(self::toPiasters($value));
    }

    public static function multiply(int $piasters, int $quantity): int
    {
        return $piasters * max(0, $quantity);
    }
}
