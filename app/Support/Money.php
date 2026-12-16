<?php

namespace App\Support;

final class Money
{
    /**
     * Format a money amount as a whole number (no decimal places), e.g. 2,400.
     */
    public static function format(int|float|string|null $amount): string
    {
        return number_format((float) ($amount ?? 0), 0);
    }

    public static function formatWithCurrency(int|float|string|null $amount): string
    {
        return self::format($amount).' '.config('shop.currency');
    }

    /**
     * Multiply a quantity by a unit price and round half-up to the nearest whole kyat.
     * Returns a NUMERIC(14,2)-compatible string, e.g. "6000.00".
     */
    public static function lineTotal(int|float|string $quantity, int|float|string $unitPrice): string
    {
        $raw = bcmul((string) $quantity, (string) $unitPrice, 2);
        $isNegative = str_starts_with($raw, '-');
        $absolute = ltrim($raw, '-');

        // bcadd truncates at scale 0, so adding 0.5 gives half-up rounding.
        $whole = bcadd($absolute, '0.5', 0);

        return bcadd($isNegative ? '-'.$whole : $whole, '0', 2);
    }
}
