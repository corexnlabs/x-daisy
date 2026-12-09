@props(['placement' => null])

@php
    $placementClass = match ($placement) {
        'top', 'bottom', 'left', 'right', 'start', 'center', 'end' => 'dropdown-'.$placement,
        'top-end', 'top-start', 'bottom-end', 'bottom-start' => 'dropdown-'.str_replace('-', ' dropdown-', $placement),
        default => null,
    };
@endphp

<div
    x-as="dropdown"
    :class="{ 'dropdown-open': $dropdown.open, 'dropdown-close': !$dropdown.open }"
    {{ $attributes->class(['dropdown', $placementClass]) }}
>
    {{ $trigger ?? '' }}
    <x-ui::menu class="dropdown-content bg-base-100 rounded-box z-10 w-52 p-2 shadow">
        {{ $slot }}
    </x-ui::menu>
</div>
