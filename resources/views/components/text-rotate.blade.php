@props(['items' => [], 'label', 'pauseLabel' => 'Pause text animation'])

@php use XDaisy\Support\Attributes; @endphp

<span {{ Attributes::exceptPrefixed($attributes, 'animation', 'pause', 'fallback')->class('inline-flex flex-wrap items-center gap-2') }}>
    <span {{ Attributes::prefixed($attributes, 'fallback')->class('sr-only motion-reduce:not-sr-only') }}>{{ $label }}</span>
    <label {{ Attributes::prefixed($attributes, 'pause')->class('daisy-label cursor-pointer motion-reduce:hidden') }}>
        <input type="checkbox" class="daisy-checkbox daisy-checkbox-xs">
        {{ $pauseLabel }}
    </label>
    <span aria-hidden="true" {{ Attributes::prefixed($attributes, 'animation')->except('aria-hidden')->class([
        'daisy-text-rotate motion-reduce:hidden',
        '[label:has(input:checked)+&>span]:[animation-play-state:paused]',
    ]) }}>
        <span>
            @if ($slot->isNotEmpty())
                {{ $slot }}
            @else
                @foreach (array_slice($items, 0, 6) as $item)
                    <span>{{ $item }}</span>
                @endforeach
            @endif
        </span>
    </span>
</span>
