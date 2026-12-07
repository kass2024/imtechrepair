<?php

namespace App\Support;

use InvalidArgumentException;

final class Money
{
    public static function minor(string|int $amount): int
    {
        if (! preg_match('/\A(\d{1,9})(?:\.(\d{1,2}))?\z/', (string) $amount, $parts)) {
            throw new InvalidArgumentException('Use an amount with up to two decimal places.');
        }

        return ((int) $parts[1] * 100) + (int) str_pad($parts[2] ?? '', 2, '0');
    }

    public static function decimal(int $amount): string
    {
        return ($amount < 0 ? '-' : '').intdiv(abs($amount), 100).'.'.str_pad((string) abs($amount % 100), 2, '0', STR_PAD_LEFT);
    }

    public static function portion(int $amount, int $basisPoints): int
    {
        return intdiv($amount, 10000) * $basisPoints + intdiv(($amount % 10000) * $basisPoints + 5000, 10000);
    }

    public static function display(int $amount, ?string $currency = null): string
    {
        $business = app(StoreSettings::class);
        $prefix = $currency === null || $currency === $business->get('currency')
            ? $business->get('symbol') : $currency.' ';
        [$whole, $fraction] = explode('.', self::decimal($amount));

        return $prefix.preg_replace('/\B(?=(\d{3})+(?!\d))/', ',', $whole).'.'.$fraction;
    }
}
