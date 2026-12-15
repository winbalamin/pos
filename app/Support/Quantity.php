<?php

namespace App\Support;

use InvalidArgumentException;

final class Quantity
{
    /**
     * Quantities are stored as NUMERIC(14,2); arithmetic goes through bcmath so
     * balances never drift the way floating point arithmetic can.
     */
    public static function normalize(int|float|string $value): string
    {
        $string = trim((string) $value);

        if ($string === '' || ! is_numeric($string)) {
            throw new InvalidArgumentException('Quantity must be numeric.');
        }

        return bcadd($string, '0', 2);
    }

    public static function add(int|float|string $left, int|float|string $right): string
    {
        return bcadd((string) $left, (string) $right, 2);
    }

    public static function subtract(int|float|string $left, int|float|string $right): string
    {
        return bcsub((string) $left, (string) $right, 2);
    }

    public static function compare(int|float|string $left, int|float|string $right): int
    {
        return bccomp((string) $left, (string) $right, 2);
    }

    /**
     * Format a quantity for display: thousands separators, no trailing zeros.
     */
    public static function format(int|float|string|null $value, int $decimals = 2): string
    {
        $normalized = bcadd((string) ($value ?? '0'), '0', $decimals);
        $isNegative = str_starts_with($normalized, '-');
        [$whole, $fraction] = array_pad(explode('.', ltrim($normalized, '-'), 2), 2, '');
        $whole = number_format((int) $whole);
        $fraction = rtrim($fraction, '0');
        $result = $fraction === '' ? $whole : $whole.'.'.$fraction;

        return $isNegative && $result !== '0' ? '-'.$result : $result;
    }

    /**
     * Format an adjustment quantity with an explicit sign.
     */
    public static function formatSigned(int|float|string|null $value): string
    {
        $normalized = bcadd((string) ($value ?? '0'), '0', 2);

        if (bccomp($normalized, '0', 2) > 0) {
            return '+'.self::format($normalized);
        }

        return self::format($normalized);
    }
}
