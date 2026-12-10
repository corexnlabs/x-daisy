@props(['placement' => null, 'size' => null])

@php
    use XDaisy\Support\Attributes;
    use XDaisy\Support\Modifiers;

    $menu = Attributes::withDefaultSize(Attributes::prefixed($attributes, 'menu')->except(['x-show', 'x-cloak']), 'menu', $size);
    $attributes = Attributes::exceptPrefixed($attributes, 'menu');
    $placementClass = match ($placement) {
        'top', 'bottom', 'left', 'right', 'start', 'center', 'end' => 'dropdown-'.$placement,
        'top-end', 'top-start', 'bottom-end', 'bottom-start' => 'dropdown-'.str_replace('-', ' dropdown-', $placement),
        default => null,
    };
    $dropdownClasses = trim('dropdown '.($placementClass ?? ''));
@endphp

<div
    x-as="overlay"
    :class="$overlay.presentation === 'dropdown'
        ? @js($dropdownClasses) + ($overlay.open ? ' dropdown-open' : ' dropdown-close')
        : ''"
    {{ $attributes->class([Modifiers::surfaceTriggerSize($size)]) }}
>
    {{ $trigger ?? '' }}
    <x-ui::menu
        :attributes="$menu->class('dropdown-content bg-base-100 rounded-box z-10 w-52 p-2 shadow')"
        x-show="$overlay.presentation === 'dropdown'"
        x-cloak
    >
        {{ $slot }}
    </x-ui::menu>
    <dialog x-as="overlay-panel" class="modal" wire:ignore.self>
        <div class="modal-box">
            {{ $slot }}
        </div>
        <button type="button" class="modal-backdrop cursor-pointer"
            x-on:click="String($overlay.dismiss ?? '').toLowerCase() !== 'manual' && $overlay.close()">close</button>
    </dialog>
</div>
