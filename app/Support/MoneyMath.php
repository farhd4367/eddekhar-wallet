<?php

namespace App\Support;

/**
 * Precision-safe monetary arithmetic helper.
 * Uses bcmath when available, falls back to float with 2 dp rounding.
 */
final class MoneyMath
{
    private const SCALE = 2;

    public static function add(string $a, string $b): string
    {
        if (function_exists('bcadd')) {
            return bcadd($a, $b, self::SCALE);
        }

        return number_format((float) $a + (float) $b, self::SCALE, '.', '');
    }

    public static function sub(string $a, string $b): string
    {
        if (function_exists('bcsub')) {
            return bcsub($a, $b, self::SCALE);
        }

        return number_format((float) $a - (float) $b, self::SCALE, '.', '');
    }

    /**
     * Returns: -1 if a < b, 0 if equal, 1 if a > b
     */
    public static function compare(string $a, string $b): int
    {
        if (function_exists('bccomp')) {
            return bccomp($a, $b, self::SCALE);
        }

        $diff = round((float) $a - (float) $b, self::SCALE);

        if ($diff > 0) {
            return 1;
        }

        if ($diff < 0) {
            return -1;
        }

        return 0;
    }

    public static function greaterThanOrEqual(string $a, string $b): bool
    {
        return self::compare($a, $b) >= 0;
    }

    public static function isPositive(string $amount): bool
    {
        return self::compare($amount, '0.00') > 0;
    }

    public static function format(string $amount): string
    {
        return number_format((float) $amount, self::SCALE, '.', '');
    }
}
