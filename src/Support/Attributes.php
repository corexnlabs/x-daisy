<?php

declare(strict_types=1);

namespace XDaisy\Support;

use Illuminate\Support\Str;
use Illuminate\View\ComponentAttributeBag;
use Illuminate\View\ComponentSlot;

final class Attributes
{
    public static function prefixed(ComponentAttributeBag $attributes, string ...$prefixes): ComponentAttributeBag
    {
        $forwarded = [];

        foreach ($prefixes as $prefix) {
            $needle = $prefix.':';

            foreach ($attributes->whereStartsWith($needle)->getAttributes() as $key => $value) {
                $forwarded[Str::after($key, $needle)] = $value;
            }
        }

        return new ComponentAttributeBag($forwarded);
    }

    public static function part(ComponentAttributeBag $attributes, string $prefix, mixed $slot = null): ComponentAttributeBag
    {
        $forwarded = self::prefixed($attributes, $prefix);

        return $slot instanceof ComponentSlot
            ? $slot->attributes->merge($forwarded->getAttributes(), escape: false)
            : $forwarded;
    }

    public static function exceptPrefixed(ComponentAttributeBag $attributes, string ...$prefixes): ComponentAttributeBag
    {
        $needles = array_map(
            fn (string $prefix): string => $prefix.':',
            $prefixes,
        );

        return $attributes->whereDoesntStartWith($needles);
    }

    public static function withDefaultSize(ComponentAttributeBag $attributes, string $component, ?string $size): ComponentAttributeBag
    {
        if ($size === null || filled($attributes->get('size'))) {
            return $attributes;
        }

        $classes = preg_split('/\s+/', trim((string) $attributes->get('class', '')));
        $sizeClasses = array_map(fn (string $size) => $component.'-'.$size, Modifiers::SIZES);

        return array_intersect($classes, $sizeClasses) !== []
            ? $attributes
            : $attributes->except('size')->merge(['size' => $size]);
    }

    /**
     * Keep field directives on the wrapper. The native control receives the rest.
     *
     * @return array{0: ComponentAttributeBag, 1: ComponentAttributeBag}
     */
    public static function partition(ComponentAttributeBag $attributes): array
    {
        $host = [];
        $control = [];

        foreach ($attributes->getAttributes() as $key => $value) {
            if (self::onHost($key)) {
                $host[$key] = $value;
            } else {
                $control[$key] = $value;
            }
        }

        return [new ComponentAttributeBag($host), new ComponentAttributeBag($control)];
    }

    /**
     * Fill empty props from the attribute bag, then remove those keys so they do not render.
     *
     * @param  array<string, mixed>  $props
     * @return array{0: array<string, mixed>, 1: ComponentAttributeBag}
     */
    public static function promote(ComponentAttributeBag $attributes, array $props): array
    {
        $keys = [];

        foreach ($props as $key => $value) {
            $kebab = Str::kebab($key);
            $keys[] = $kebab;

            if ($kebab !== $key) {
                $keys[] = $key;
            }

            if (! self::blank($value)) {
                continue;
            }

            $fromBag = self::bagValue($attributes, $kebab === $key ? [$key] : [$kebab, $key]);

            if ($fromBag !== null) {
                $props[$key] = $fromBag;
            }
        }

        return [$props, $attributes->except($keys)];
    }

    /**
     * @param  list<string>  $keys
     */
    private static function bagValue(ComponentAttributeBag $attributes, array $keys): mixed
    {
        $values = $attributes->getAttributes();

        foreach ($keys as $key) {
            if (! array_key_exists($key, $values)) {
                continue;
            }

            if (self::blank($values[$key])) {
                return null;
            }

            return $values[$key];
        }

        return null;
    }

    private static function onHost(string $key): bool
    {
        return $key === 'class'
            || $key === 'error'
            || str_starts_with($key, 'x-')
            || str_starts_with($key, ':')
            || str_starts_with($key, '@')
            || str_starts_with($key, 'wire:');
    }

    private static function blank(mixed $value): bool
    {
        return $value === null || $value === false || $value === '';
    }
}
