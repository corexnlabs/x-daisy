@props(['id' => null, 'size' => null, 'layout' => null, 'mobileLabel' => 'Open navigation'])

@php
    use XDaisy\Support\Attributes;
    use XDaisy\Support\Modifiers;
    $id ??= $attributes->get('id');
    $toggleAttributes = Attributes::part($attributes, 'toggle', $toggle ?? null);
    $toggleAttributes = Attributes::withDefaultSize($toggleAttributes, 'daisy-btn', in_array($size, Modifiers::SIZES, true) ? $size : null);
@endphp

@if ($id !== null)
    <button type="button" popovertarget="{{ $id }}"
        {{ $toggleAttributes->except(['type', 'popovertarget', 'size'])->class(['daisy-btn sm:hidden', Modifiers::sizeClass('daisy-btn', $toggleAttributes->get('size'))]) }}>{{ $toggle ?? $mobileLabel }}</button>
@endif
<nav {{ Attributes::exceptPrefixed($attributes, 'toggle', 'active')->except(['id', 'popover'])->class([
    'daisy-megamenu', ([
        'xs' => 'daisy-megamenu-xs',
        'sm' => 'daisy-megamenu-sm',
        'md' => 'daisy-megamenu-md',
        'lg' => 'daisy-megamenu-lg',
        'xl' => 'daisy-megamenu-xl',
    ][$size] ?? null),
    'daisy-megamenu-wide' => $layout === 'wide', 'daisy-megamenu-full' => $layout === 'full',
    'flex-col items-start' => $layout === 'vertical',
    '[--mm-display:flex]' => $id !== null,
])->merge(['aria-label' => 'Main navigation']) }} @if ($id !== null) id="{{ $id }}" popover @endif>
    <span aria-hidden="true" {{ Attributes::prefixed($attributes, 'active')->class('daisy-megamenu-active') }}></span>
    {{ $slot }}
</nav>
