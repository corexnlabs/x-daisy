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
    public const TEXTAREA_VARIANTS = ['ghost'];

    /** @var list<string> */
    public const SELECT_VARIANTS = ['ghost'];

    /** @var list<string> */
    public const FILE_VARIANTS = ['ghost'];

    /** @var list<string> */
    public const SHAPES = ['square', 'circle'];

    public static function textColor(?string $color): string
    {
        return match ($color) {
            'neutral' => 'text-neutral',
            'secondary' => 'text-secondary',
            'accent' => 'text-accent',
            'info' => 'text-info',
            'success' => 'text-success',
            'warning' => 'text-warning',
            'error' => 'text-error',
            default => 'text-primary',
        };
    }

    public static function compactSize(?string $size): ?string
    {
        return match ($size) {
            'xs', 'sm' => 'xs',
            'md' => 'sm',
            'lg' => 'md',
            'xl' => 'lg',
            default => null,
        };
    }

    public static function sizeClass(string $component, ?string $size): ?string
    {
        if (! self::present($size)) {
            return null;
        }

        self::assertAllowed($size, self::SIZES, 'size');

        return $component.'-'.$size;
    }

    public static function surfaceTriggerSize(?string $size): ?string
    {
        $class = self::sizeClass('daisy-btn', $size);

        return $class === null ? null : '[:where(&)>:where([data-ui-surface-trigger])]:'.$class;
    }

    /**
     * @return list<string>
     */
    public static function badge(?string $color, ?string $variant, ?string $size): array
    {
        return self::classes('daisy-badge', $color, $variant, self::BADGE_VARIANTS, $size);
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
        $classes = self::classes('daisy-btn', $color, $variant, self::BUTTON_VARIANTS, $size);

        if ($shape !== null && $shape !== '') {
            self::assertAllowed($shape, self::SHAPES, 'shape');
            $classes[] = 'daisy-btn-'.$shape;
        }

        if ($wide) {
            $classes[] = 'daisy-btn-wide';
        }

        if ($block) {
            $classes[] = 'daisy-btn-block';
        }

        if ($active) {
            $classes[] = 'daisy-btn-active';
        }

        if ($disabled) {
            $classes[] = 'daisy-btn-disabled';
        }

        return $classes;
    }

    /**
     * @return list<string>
     */
    public static function input(?string $color, ?string $variant, ?string $size): array
    {
        return self::classes('daisy-input', $color, $variant, self::INPUT_VARIANTS, $size);
    }

    /**
     * @return list<string>
     */
    public static function textarea(?string $color, ?string $variant, ?string $size): array
    {
        return self::classes('daisy-textarea', $color, $variant, self::TEXTAREA_VARIANTS, $size);
    }

    /**
     * @return list<string>
     */
    public static function select(?string $color, ?string $variant, ?string $size): array
    {
        return self::classes('daisy-select', $color, $variant, self::SELECT_VARIANTS, $size);
    }

    /**
     * @return list<string>
     */
    public static function file(?string $color, ?string $variant, ?string $size): array
    {
        return self::classes('daisy-file-input', $color, $variant, self::FILE_VARIANTS, $size);
    }

    /**
     * @return list<string>
     */
    public static function checkbox(?string $color, ?string $size): array
    {
        return self::classes('daisy-checkbox', $color, null, [], $size);
    }

    /**
     * @return list<string>
     */
    public static function radio(?string $color, ?string $size): array
    {
        return self::classes('daisy-radio', $color, null, [], $size);
    }

    /**
     * @return list<string>
     */
    public static function toggle(?string $color, ?string $size): array
    {
        return self::classes('daisy-toggle', $color, null, [], $size);
    }

    /**
     * @return list<string>
     */
    public static function range(?string $color, ?string $size, bool $vertical): array
    {
        $classes = self::classes('daisy-range', $color, null, [], $size);

        if ($vertical) {
            $classes[] = 'daisy-range-vertical';
        }

        return $classes;
    }

    /**
     * @return list<string>
     */
    public static function progress(?string $color): array
    {
        return self::classes('daisy-progress', $color, null, [], null);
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

        if (($sizeClass = self::sizeClass($component, $size)) !== null) {
            $classes[] = $sizeClass;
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
