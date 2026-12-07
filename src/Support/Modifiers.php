<?php

declare(strict_types=1);

namespace XDaisy\Support;

use InvalidArgumentException;

final class Modifiers
{
    /** @var list<string> */
    public const COLORS = ['neutral', 'primary', 'secondary', 'accent', 'info', 'success', 'warning', 'error'];

    /** @var list<string> */
    public const SIZES = ['xs', 'sm', 'md', 'lg', 'xl'];

    /** @var list<string> */
    public const BUTTON_VARIANTS = ['outline', 'dash', 'soft', 'ghost', 'link'];

    /** @var list<string> */
    public const BADGE_VARIANTS = ['outline', 'dash', 'soft', 'ghost'];

    /** @var list<string> */
    public const INPUT_VARIANTS = ['ghost'];

    /** @var list<string> */
    public const SHAPES = ['square', 'circle'];

    /**
     * @return list<string>
     */
    public static function badge(?string $color, ?string $variant, ?string $size): array
    {
        return self::classes('badge', $color, $variant, self::BADGE_VARIANTS, $size);
    }

    /**
     * @return list<string>
     */
    public static function button(
        ?string $color,
        ?string $variant,
        ?string $size,
        ?string $shape,
        bool $wide,
        bool $block,
        bool $active,
        bool $disabled,
    ): array {
        $classes = self::classes('btn', $color, $variant, self::BUTTON_VARIANTS, $size);

        if ($shape !== null && $shape !== '') {
            self::assertAllowed($shape, self::SHAPES, 'shape');
            $classes[] = 'btn-'.$shape;
        }

        if ($wide) {
            $classes[] = 'btn-wide';
        }

        if ($block) {
            $classes[] = 'btn-block';
        }

        if ($active) {
            $classes[] = 'btn-active';
        }

        if ($disabled) {
            $classes[] = 'btn-disabled';
        }

        return $classes;
    }

    /**
     * @return list<string>
     */
    public static function input(?string $color, ?string $variant, ?string $size): array
    {
        return self::classes('input', $color, $variant, self::INPUT_VARIANTS, $size);
    }

    /**
     * @param  list<string>  $variants
     * @return list<string>
     */
    private static function classes(string $component, ?string $color, ?string $variant, array $variants, ?string $size): array
    {
        $classes = [$component];

        if (self::present($color)) {
            self::assertAllowed($color, self::COLORS, 'color');
            $classes[] = $component.'-'.$color;
        }

        if (self::present($variant)) {
            self::assertAllowed($variant, $variants, 'variant');
            $classes[] = $component.'-'.$variant;
        }

        if (self::present($size)) {
            self::assertAllowed($size, self::SIZES, 'size');
            $classes[] = $component.'-'.$size;
        }

        return $classes;
    }

    private static function present(?string $value): bool
    {
        return $value !== null && $value !== '';
    }

    /**
     * @param  list<string>  $allowed
     */
    private static function assertAllowed(string $value, array $allowed, string $name): void
    {
        if (! in_array($value, $allowed, true)) {
            throw new InvalidArgumentException($name.' ['.$value.'] is not a DaisyUI '.$name.'. Allowed: '.implode(', ', $allowed).'.');
        }
    }
}
