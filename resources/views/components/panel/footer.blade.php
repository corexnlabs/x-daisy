@props(['persistent' => false])

@php use XDaisy\Support\Attributes; @endphp

<footer @unless (filter_var($persistent, FILTER_VALIDATE_BOOLEAN)) data-panel-fold x-bind:hidden="$panel.contentHidden" x-bind:inert="$panel.collapsed" @endunless
    {{ Attributes::exceptPrefixed($attributes, 'start', 'end')->class('flex shrink-0 flex-wrap items-center gap-2') }}>
    @isset($start)
        <div {{ Attributes::part($attributes, 'start', $start)->class('daisy-card-actions') }}>{{ $start }}</div>
    @endisset
    @if ($slot->isNotEmpty())
        @if (isset($start) || isset($end))
            <div class="flex min-w-0 flex-1 justify-center">{{ $slot }}</div>
        @else
            <div class="w-full min-w-0">{{ $slot }}</div>
        @endif
    @endif
    @isset($end)
        <div {{ Attributes::part($attributes, 'end', $end)->class('daisy-card-actions ms-auto') }}>{{ $end }}</div>
    @endisset
</footer>
