@props(['placement' => null, 'size' => null])

@php
    use XDaisy\Support\Attributes;
    use XDaisy\Support\Modifiers;

    $menu = Attributes::withDefaultSize(Attributes::prefixed($attributes, 'menu'), 'menu', $size);
    $attributes = Attributes::exceptPrefixed($attributes, 'menu');
    $placementClass = match ($placement) {
        'top', 'bottom', 'left', 'right', 'start', 'center', 'end' => 'dropdown-'.$placement,
        'top-end', 'top-start', 'bottom-end', 'bottom-start' => 'dropdown-'.str_replace('-', ' dropdown-', $placement),
        default => null,
    };
@endphp

<div
    x-as="dropdown"
    :class="{ 'dropdown-open': $dropdown.open, 'dropdown-close': !$dropdown.open }"
    {{ $attributes->class(['dropdown', $placementClass, Modifiers::surfaceTriggerSize($size)]) }}
>
    {{ $trigger ?? '' }}
    <x-ui::menu :attributes="$menu->class('dropdown-content bg-base-100 rounded-box z-10 w-52 p-2 shadow')">
        {{ $slot }}
    </x-ui::menu>
</div>
