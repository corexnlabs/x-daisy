@php use XDaisy\Support\Attributes; @endphp

<div {{ Attributes::exceptPrefixed($attributes, 'toolbar', 'content')->class('mockup-browser') }}>
    @isset($toolbar)
        <div {{ Attributes::part($attributes, 'toolbar', $toolbar)->class('mockup-browser-toolbar') }}>{{ $toolbar }}</div>
    @endisset
    <div {{ Attributes::part($attributes, 'content', $slot) }}>{{ $slot }}</div>
</div>
