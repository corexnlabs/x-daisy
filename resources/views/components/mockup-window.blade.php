@php use XDaisy\Support\Attributes; @endphp

<div {{ Attributes::exceptPrefixed($attributes, 'content')->class('daisy-mockup-window') }}>
    <div {{ Attributes::part($attributes, 'content', $slot) }}>{{ $slot }}</div>
</div>
