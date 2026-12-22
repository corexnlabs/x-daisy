@props(['placement' => null, 'size' => null])

@php
    use XDaisy\Support\Attributes;
    use XDaisy\Support\Modifiers;

    $menu = Attributes::withDefaultSize(Attributes::prefixed($attributes, 'menu')->except(['x-show', 'x-cloak']), 'daisy-menu', $size);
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
    $dropdownClasses = trim('daisy-dropdown '.($placementClass ?? ''));
@endphp

<div
    x-as="overlay"
    :class="$overlay.presentation === 'dropdown'
        ? @js($dropdownClasses) + ($overlay.open ? ' daisy-dropdown-open' : ' daisy-dropdown-close')
        : ''"
    {{ $attributes->class([Modifiers::surfaceTriggerSize($size)]) }}
>
    {{ $trigger ?? '' }}
    <x-ui::menu
        :attributes="$menu->class('daisy-dropdown-content bg-base-100 daisy-rounded-box z-10 w-52 p-2 shadow')"
        x-show="$overlay.presentation === 'dropdown'"
        x-cloak
    >
        {{ $slot }}
    </x-ui::menu>
    <dialog x-as="overlay-panel" class="daisy-modal" wire:ignore.self>
        <div data-ui-dialog-box class="daisy-modal-box">
            {{ $slot }}
        </div>
        <button type="button" class="daisy-modal-backdrop cursor-pointer"
            x-on:click="String($overlay.dismiss ?? '').toLowerCase() !== 'manual' && $overlay.close()">close</button>
    </dialog>
</div>
