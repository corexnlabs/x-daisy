@props(['placement' => null])

@php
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
    {{ $attributes }}
>
    {{ $trigger ?? '' }}
    <ul
        class="dropdown-content menu bg-base-100 rounded-box z-10 w-52 p-2 shadow"
        x-show="$overlay.presentation === 'dropdown'"
        x-cloak
    >
        {{ $slot }}
    </ul>
    <dialog x-as="overlay-panel" class="modal">
        <div class="modal-box">
            {{ $slot }}
        </div>
        <form method="dialog" class="modal-backdrop">
            <button type="submit">close</button>
        </form>
    </dialog>
</div>
