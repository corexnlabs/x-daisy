@props([
    'href' => null,
    'heading' => false,
    'active' => false,
    'disabled' => false,
])

@php
    use XDaisy\Support\Attributes;

    $itemAttributes = Attributes::prefixed($attributes, 'item');
    $detailsAttributes = Attributes::prefixed($attributes, 'details');
    $attributes = Attributes::exceptPrefixed($attributes, 'item', 'details');

    $isHeading = filter_var($heading, FILTER_VALIDATE_BOOLEAN);
    $isActive = filter_var($active, FILTER_VALIDATE_BOOLEAN);
    $isDisabled = filter_var($disabled, FILTER_VALIDATE_BOOLEAN);
    $isLink = $href !== null && $href !== '';
@endphp

@if ($isHeading)
    <li {{ $attributes->merge($itemAttributes->getAttributes(), escape: false)->class('daisy-menu-title') }}>{{ $slot }}</li>
@elseif (isset($submenu))
    <li {{ $itemAttributes }}>
        <details {{ $detailsAttributes }}>
            <summary {{ $attributes }}>{{ $slot }}</summary>
            <ul {{ $submenu->attributes }}>{{ $submenu }}</ul>
        </details>
    </li>
@else
    <li {{ $itemAttributes->class(['daisy-menu-disabled' => $isDisabled]) }}>
        @if ($isLink && $isDisabled)
            <span {{ $attributes->except(['href', 'role', 'aria-disabled', 'tabindex', 'contenteditable'])->class(['daisy-menu-active' => $isActive]) }} role="link" aria-disabled="true">{{ $slot }}</span>
        @elseif ($isLink)
            <a href="{{ $href }}" {{ $attributes->class(['daisy-menu-active' => $isActive]) }}>{{ $slot }}</a>
        @else
            <button @disabled($isDisabled) {{ $attributes->class(['daisy-menu-active' => $isActive])->merge(['type' => 'button']) }}>{{ $slot }}</button>
        @endif
    </li>
@endif
