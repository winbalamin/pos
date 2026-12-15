<?php

namespace App\Support;

final class Money
{
    public static function format(int|float|string|null $amount): string
    {
        return number_format((float) ($amount ?? 0), 2);
    }

    public static function formatWithCurrency(int|float|string|null $amount): string
    {
        return self::format($amount).' '.config('shop.currency');
    }
}
