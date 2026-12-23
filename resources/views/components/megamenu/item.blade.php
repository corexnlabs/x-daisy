@props(['id'])

@php use XDaisy\Support\Attributes; @endphp

<button type="button" popovertarget="{{ $id }}" {{ Attributes::part($attributes, 'trigger', $trigger ?? null)->except(['type', 'popovertarget']) }}>
    {{ $trigger ?? $id }}
</button>
<div id="{{ $id }}" popover {{ Attributes::exceptPrefixed($attributes, 'trigger')->except(['id', 'popover'])->class('[&:not(:popover-open)]:hidden') }}>
    {{ $slot }}
</div>
