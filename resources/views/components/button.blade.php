@props([
    'color' => null,
    'variant' => null,
    'size' => null,
    'shape' => null,
    'wide' => false,
    'block' => false,
    'active' => false,
    'disabled' => false,
    'href' => null,
    'type' => 'button',
    'icon' => null,
    'iconStart' => null,
    'iconEnd' => null,
    'badge' => null,
    'badgeStart' => null,
    'badgeEnd' => null,
])

@php
    use Illuminate\View\ComponentSlot;
    use XDaisy\Support\Attributes;
    use XDaisy\Support\Modifiers;

    $flag = function (mixed $value): bool {
        return filter_var($value, FILTER_VALIDATE_BOOLEAN);
    };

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

    $startBadgeSlot = $badge instanceof ComponentSlot ? $badge : null;
    $startBadgeText = $startBadgeSlot ? null : ($text($badge) ?? $text($badgeStart));
    $endBadgeSlot = $badgeEnd instanceof ComponentSlot ? $badgeEnd : null;
    $endBadgeText = $endBadgeSlot ? null : $text($badgeEnd);

    $hasIcon = $startIconSlot || $startIconName || $endIconSlot || $endIconName;
    $hasBadge = $startBadgeSlot || $startBadgeText !== null || $endBadgeSlot || $endBadgeText !== null;
    $iconOnly = $hasIcon && ! $hasBadge && trim($slot->toHtml()) === '';
    $shapeName = $text($shape) ?? ($iconOnly ? 'square' : null);

    $isDisabled = $flag($disabled);
    $classes = Modifiers::button(
        $text($color),
        $text($variant),
        $text($size),
        $shapeName,
        $flag($wide),
        $flag($block),
        $flag($active),
        $isDisabled,
    );
    $tag = $text($href) ? 'a' : 'button';

    $startIconAttributes = Attributes::prefixed($attributes, 'icon-start', 'icon');
    $endIconAttributes = Attributes::prefixed($attributes, 'icon-end');
    $badgeSize = Modifiers::compactSize($text($size));
    $startBadgeAttributes = Attributes::withDefaultSize(Attributes::prefixed($attributes, 'badge-start', 'badge'), 'daisy-badge', $badgeSize);
    $endBadgeAttributes = Attributes::withDefaultSize(Attributes::prefixed($attributes, 'badge-end'), 'daisy-badge', $badgeSize);
    $attributes = Attributes::exceptPrefixed(
        $attributes,
        'icon',
        'icon-start',
        'icon-end',
        'badge',
        'badge-start',
        'badge-end',
    );
@endphp

<{{ $tag }}
    @if ($tag === 'a')
        href="{{ $href }}"
        @if ($isDisabled) role="button" aria-disabled="true" tabindex="-1" @endif
    @else
        type="{{ $type }}"
        @disabled($isDisabled)
    @endif
    {{ $attributes->class($classes) }}
>
    @if ($startIconSlot)
        {{ $startIconSlot }}
    @elseif ($startIconName)
        <x-ui::icon :name="$startIconName" :attributes="$startIconAttributes" />
    @endif
    @if ($startBadgeSlot)
        {{ $startBadgeSlot }}
    @elseif ($startBadgeText !== null)
        <x-ui::badge :attributes="$startBadgeAttributes">{{ $startBadgeText }}</x-ui::badge>
    @endif
    {{ $slot }}
    @if ($endBadgeSlot)
        {{ $endBadgeSlot }}
    @elseif ($endBadgeText !== null)
        <x-ui::badge :attributes="$endBadgeAttributes">{{ $endBadgeText }}</x-ui::badge>
    @endif
    @if ($endIconSlot)
        {{ $endIconSlot }}
    @elseif ($endIconName)
        <x-ui::icon :name="$endIconName" :attributes="$endIconAttributes" />
    @endif
</{{ $tag }}>
