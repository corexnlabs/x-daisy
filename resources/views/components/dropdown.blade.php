@props(['placement' => null, 'size' => null])

@php
    use XDaisy\Support\Attributes;
    use XDaisy\Support\Modifiers;

    $menu = Attributes::withDefaultSize(Attributes::prefixed($attributes, 'menu'), 'daisy-menu', $size);
    $attributes = Attributes::exceptPrefixed($attributes, 'menu');
    $placementClass = match ($placement) {
        'top' => 'daisy-dropdown-top',
        'bottom' => 'daisy-dropdown-bottom',
        'left' => 'daisy-dropdown-left',
        'right' => 'daisy-dropdown-right',
        'start' => 'daisy-dropdown-start',
        'center' => 'daisy-dropdown-center',
        'end' => 'daisy-dropdown-end',
        'top-end' => 'daisy-dropdown-top daisy-dropdown-end',
        'top-start' => 'daisy-dropdown-top daisy-dropdown-start',
        'bottom-end' => 'daisy-dropdown-bottom daisy-dropdown-end',
        'bottom-start' => 'daisy-dropdown-bottom daisy-dropdown-start',
        default => null,
    };
@endphp

<div
    x-as="dropdown"
    :class="{ 'daisy-dropdown-open': $dropdown.open, 'daisy-dropdown-close': !$dropdown.open }"
    {{ $attributes->class(['daisy-dropdown', $placementClass, Modifiers::surfaceTriggerSize($size)]) }}
>
    {{ $trigger ?? '' }}
    <x-ui::menu :attributes="$menu->class('daisy-dropdown-content bg-base-100 daisy-rounded-box z-10 w-52 p-2 shadow')">
        {{ $slot }}
    </x-ui::menu>
</div>
