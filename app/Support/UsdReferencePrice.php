<?php

namespace App\Support;

use InvalidArgumentException;

final class UsdReferencePrice
{
    public const MAX_CENTS = 9999999999;

    public static function parse(string $value): ?int
    {
        if (preg_match('/^([0-9]+)(?:\.([0-9]{1,2}))?$/D', $value, $matches) !== 1) {
            return null;
        }

        $whole = ltrim($matches[1], '0');
        $whole = $whole === '' ? '0' : $whole;

        if (strlen($whole) > 8) {
            return null;
        }

        $fraction = $matches[2] ?? '';
        $fractionCents = match (strlen($fraction)) {
            0 => 0,
            1 => ((int) $fraction) * 10,
            default => (int) $fraction,
        };

        $cents = ((int) $whole) * 100 + $fractionCents;

        if ($cents < 1 || $cents > self::MAX_CENTS) {
            return null;
        }

        return $cents;
    }

    public static function format(int $cents): string
    {
        if ($cents < 0) {
            throw new InvalidArgumentException('USD cents must not be negative.');
        }

        $whole = intdiv($cents, 100);
        $fraction = $cents % 100;

        return $whole.'.'.str_pad((string) $fraction, 2, '0', STR_PAD_LEFT);
    }
}
