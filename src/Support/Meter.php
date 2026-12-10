<?php

declare(strict_types=1);

namespace XDaisy\Support;

final class Meter
{
    /** @return array{value: float, min: float, max: float, low: ?float, high: ?float, optimum: ?float, status: ?string} */
    public static function measure(mixed $value, mixed $min, mixed $max, mixed $low, mixed $high, mixed $optimum): array
    {
        $min = self::number($min) ?? 0;
        $max = self::number($max) ?? 100;
        if ($max <= $min || ! is_finite($max - $min)) {
            [$min, $max] = [0, 100];
        }

        $value = max($min, min($max, self::number($value) ?? 0));
        $low = self::number($low);
        $high = self::number($high);
        $optimum = self::number($optimum);
        $status = null;

        if ($low !== null || $high !== null || $optimum !== null) {
            $lower = max($min, min($max, $low ?? $min));
            $upper = max($lower, min($max, $high ?? $max));
            $ideal = max($min, min($max, $optimum ?? ($min + ($max - $min) / 2)));

            $status = match (true) {
                $ideal < $lower => match (true) {
                    $value <= $lower => 'success',
                    $value <= $upper => 'warning',
                    default => 'error',
                },
                $ideal > $upper => match (true) {
                    $value >= $upper => 'success',
                    $value >= $lower => 'warning',
                    default => 'error',
                },
                $value >= $lower && $value <= $upper => 'success',
                default => 'warning',
            };

            $low = $low === null ? null : $lower;
            $high = $high === null ? null : $upper;
            $optimum = $optimum === null ? null : $ideal;
        }

        return compact('value', 'min', 'max', 'low', 'high', 'optimum', 'status');
    }

    private static function number(mixed $value): ?float
    {
        return is_numeric($value) && is_finite((float) $value) ? (float) $value : null;
    }
}
