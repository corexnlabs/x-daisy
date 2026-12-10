<?php

declare(strict_types=1);

namespace XDaisy\Support;

final class Sparkline
{
    /** @return array{width: float, height: float, stroke: float, line: string, area: string, count: int} */
    public static function plot(iterable $data, mixed $width, mixed $height, mixed $strokeWidth): array
    {
        $width = self::positiveNumber($width, 100);
        $height = self::positiveNumber($height, 28);
        $stroke = min(self::positiveNumber($strokeWidth, 1.5), min($width, $height) / 3);
        $values = [];

        foreach ($data as $sample) {
            if (is_numeric($sample) && is_finite((float) $sample)) {
                $values[] = (float) $sample;
            }
        }

        $count = count($values);
        $line = '';
        $area = '';

        if ($count >= 2) {
            $min = min($values);
            $max = max($values);
            $range = $max - $min;
            $divisor = is_finite($range) ? 1 : max(abs($min), abs($max));
            $floor = $min / $divisor;
            $span = $max / $divisor - $floor;
            $points = [];

            foreach ($values as $index => $value) {
                $x = $stroke + $index / ($count - 1) * ($width - 2 * $stroke);
                $fraction = $span > 0 ? ($value / $divisor - $floor) / $span : 0.5;
                $y = $stroke + (1 - $fraction) * ($height - 2 * $stroke);
                $points[] = round($x, 4).','.round($y, 4);
            }

            $line = 'M'.implode(' L', $points);
            $area = $line.' L'.round($width - $stroke, 4).','.$height.' L'.round($stroke, 4).','.$height.' Z';
        }

        return compact('width', 'height', 'stroke', 'line', 'area', 'count');
    }

    private static function positiveNumber(mixed $value, float $default): float
    {
        return is_numeric($value) && is_finite((float) $value) && (float) $value > 0 ? (float) $value : $default;
    }
}
