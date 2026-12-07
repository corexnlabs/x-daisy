@php
    use Illuminate\View\ComponentSlot;
    use XDaisy\Support\Attributes;
    use XDaisy\Support\Modifiers;

    $attributes ??= new Illuminate\View\ComponentAttributeBag;

    [$promoted, $attributes] = Attributes::promote($attributes, [
        'color' => $color ?? null,
        'variant' => $variant ?? null,
        'size' => $size ?? null,
        'icon' => $icon ?? null,
        'iconStart' => $iconStart ?? null,
        'iconEnd' => $iconEnd ?? null,
    ]);

    $color = $promoted['color'];
    $variant = $promoted['variant'];
    $size = $promoted['size'];
    $icon = $promoted['icon'];
    $iconStart = $promoted['iconStart'];
    $iconEnd = $promoted['iconEnd'];

    $text = function (mixed $value): ?string {
        if ($value instanceof ComponentSlot || $value === null || $value === false || $value === '') {
            return null;
        }

        return (string) $value;
    };

    $startIconSlot = $icon instanceof ComponentSlot ? $icon : null;
    $startIconName = $startIconSlot ? null : ($text($icon) ?? $text($iconStart));
    $endIconSlot = $iconEnd instanceof ComponentSlot ? $iconEnd : null;
    $endIconName = $endIconSlot ? null : $text($iconEnd);

    $startIconAttributes = Attributes::prefixed($attributes, 'icon-start', 'icon');
    $endIconAttributes = Attributes::prefixed($attributes, 'icon-end');
    $attributes = Attributes::exceptPrefixed($attributes, 'icon', 'icon-start', 'icon-end');
@endphp

@props([
    'color' => null,
    'variant' => null,
    'size' => null,
    'icon' => null,
    'iconStart' => null,
    'iconEnd' => null,
])

<span {{ $attributes->class(Modifiers::badge($text($color), $text($variant), $text($size))) }}>
    @if ($startIconSlot)
        {{ $startIconSlot }}
    @elseif ($startIconName)
        <x-ui::icon :name="$startIconName" :attributes="$startIconAttributes" />
    @endif
    {{ $slot }}
    @if ($endIconSlot)
        {{ $endIconSlot }}
    @elseif ($endIconName)
        <x-ui::icon :name="$endIconName" :attributes="$endIconAttributes" />
    @endif
</span>
