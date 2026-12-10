@props(['overlay' => false])

@php use XDaisy\Support\Attributes; @endphp

<div {{ Attributes::exceptPrefixed($attributes, 'overlay', 'content')->class('hero') }}>
    @if (filter_var($overlay, FILTER_VALIDATE_BOOLEAN))
        <div aria-hidden="true" {{ Attributes::prefixed($attributes, 'overlay')->except('aria-hidden')->class('hero-overlay') }}></div>
    @endif
    <div {{ Attributes::part($attributes, 'content', $slot)->class('hero-content') }}>{{ $slot }}</div>
</div>
