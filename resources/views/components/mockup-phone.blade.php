@php use XDaisy\Support\Attributes; @endphp

<div {{ Attributes::exceptPrefixed($attributes, 'camera', 'display')->class('daisy-mockup-phone max-w-full') }}>
    <div aria-hidden="true" {{ Attributes::prefixed($attributes, 'camera')->except('aria-hidden')->class('daisy-mockup-phone-camera') }}></div>
    <div {{ Attributes::part($attributes, 'display', $slot)->class('daisy-mockup-phone-display') }}>{{ $slot }}</div>
</div>
