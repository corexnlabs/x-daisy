<?php

declare(strict_types=1);

namespace XDaisy\Support;

final class Color
{
    public const DEFAULT_HEX = '#6366f1';

    public static function hex(mixed $value): ?string
    {
        if (! is_string($value)) {
            return null;
        }

        $hex = strtolower(trim($value));
        if (str_starts_with($hex, '#')) {
            $hex = substr($hex, 1);
        }

        if (preg_match('/^[0-9a-f]{3}$/D', $hex)) {
            return '#'.preg_replace('/./', '$0$0', $hex);
        }

        return preg_match('/^[0-9a-f]{6}$/D', $hex) ? '#'.$hex : null;
    }
}
