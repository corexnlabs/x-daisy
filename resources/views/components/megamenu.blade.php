@props(['id' => null, 'size' => null, 'layout' => null, 'mobileLabel' => 'Open navigation'])

@php
    use XDaisy\Support\Attributes;
    $id ??= $attributes->get('id');
@endphp

@if ($id !== null)
    <button type="button" popovertarget="{{ $id }}"
        {{ Attributes::part($attributes, 'toggle', $toggle ?? null)->except(['type', 'popovertarget'])->class('btn sm:hidden') }}>{{ $toggle ?? $mobileLabel }}</button>
@endif
<nav {{ Attributes::exceptPrefixed($attributes, 'toggle', 'active')->except(['id', 'popover'])->class([
    'megamenu', ([
        'xs' => 'megamenu-xs',
        'sm' => 'megamenu-sm',
        'md' => 'megamenu-md',
        'lg' => 'megamenu-lg',
        'xl' => 'megamenu-xl',
    ][$size] ?? null),
    'megamenu-wide' => $layout === 'wide', 'megamenu-full' => $layout === 'full',
    'flex-col items-start' => $layout === 'vertical',
    '[--mm-display:flex]' => $id !== null,
])->merge(['aria-label' => 'Main navigation']) }} @if ($id !== null) id="{{ $id }}" popover @endif>
    <span aria-hidden="true" {{ Attributes::prefixed($attributes, 'active')->class('megamenu-active') }}></span>
    {{ $slot }}
</nav>
