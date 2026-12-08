<?php
declare(strict_types=1);

namespace Audit;

/**
 * Formats an amount with two decimals, rounding half away from zero.
 *
 * number_format() stopped "pre-rounding" floats in PHP 8.4, so 0.75 * 0.25 * 1.2
 * (stored as 0.22499999999999998) became 0.22 instead of 0.23. This reproduces the
 * PHP 5.3–8.3 algorithm (_php_math_round): first round to the 15 significant digits
 * a double can hold, then round half up. The output is the same on every PHP version.
 *
 * @internal
 */
final class Money
{
    public static function format(float $value): string
    {
        $rounded = self::round($value, 2);
        if ($rounded == 0.0) {
            $rounded = 0.0;
        }

        return sprintf('%.2F', $rounded);
    }

    private static function round(float $value, int $places): float
    {
        if (!is_finite($value) || $value == 0.0) {
            return $value;
        }

        $precisionPlaces = 14 - (int) floor(log10(abs($value)));
        $f1 = 10 ** $places;

        if ($precisionPlaces > $places && $precisionPlaces - 15 < $places) {
            $tmp = self::roundHelper(self::scale($value, $precisionPlaces));
            $tmp = $tmp / 10 ** max(-60, $precisionPlaces - $places);
        } else {
            $tmp = $value * $f1;
            if (abs($tmp) >= 1e15) {
                return $value;
            }
        }

        $tmp = self::roundHelper($tmp);

        return $tmp / $f1;
    }

    private static function scale(float $value, int $places): float
    {
        return $places >= 0 ? $value * 10 ** $places : $value / 10 ** -$places;
    }

    private static function roundHelper(float $value): float
    {
        return $value >= 0.0 ? floor($value + 0.5) : ceil($value - 0.5);
    }
}
