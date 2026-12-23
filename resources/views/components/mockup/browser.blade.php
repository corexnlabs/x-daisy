@php use XDaisy\Support\Attributes; @endphp

<div {{ Attributes::exceptPrefixed($attributes, 'toolbar', 'content')->class('daisy-mockup-browser') }}>
    @isset($toolbar)
        <div {{ Attributes::part($attributes, 'toolbar', $toolbar)->class('daisy-mockup-browser-toolbar') }}>{{ $toolbar }}</div>
    @endisset
    <div {{ Attributes::part($attributes, 'content', $slot) }}>{{ $slot }}</div>
</div>
