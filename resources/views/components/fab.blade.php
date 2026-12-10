@props(['id', 'placement' => 'end'])

@php use XDaisy\Support\Attributes; @endphp

<div {{ Attributes::exceptPrefixed($attributes, 'trigger', 'panel')->class(['fab', 'start-4 end-auto items-start' => $placement === 'start']) }}>
    @if (isset($trigger))
        <button type="button" popovertarget="{{ $id }}"
            {{ Attributes::part($attributes, 'trigger', $trigger)->except(['type', 'popovertarget'])->class('btn btn-circle btn-primary') }}>{{ $trigger }}</button>
        <div id="{{ $id }}" popover
            {{ Attributes::prefixed($attributes, 'panel')->except(['id', 'popover'])->class([
                'inset-auto bottom-20 m-0 rounded-box border border-base-300 bg-base-100 p-3 shadow-lg [&:not(:popover-open)]:hidden [&:popover-open]:visible [&:popover-open]:opacity-100 [&:popover-open]:scale-100',
                'start-4' => $placement === 'start', 'end-4' => $placement !== 'start',
            ]) }}>
            {{ $slot }}
        </div>
    @else
        {{ $slot }}
    @endif
</div>
