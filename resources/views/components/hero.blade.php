@props(['overlay' => false])

@php use XDaisy\Support\Attributes; @endphp

<div {{ Attributes::exceptPrefixed($attributes, 'overlay', 'content')->class('daisy-hero') }}>
    @if (filter_var($overlay, FILTER_VALIDATE_BOOLEAN))
        <div aria-hidden="true" {{ Attributes::prefixed($attributes, 'overlay')->except('aria-hidden')->class('daisy-hero-overlay') }}></div>
    @endif
    <div {{ Attributes::part($attributes, 'content', $slot)->class('daisy-hero-content') }}>{{ $slot }}</div>
</div>
