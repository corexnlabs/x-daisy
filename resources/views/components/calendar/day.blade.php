<button
    type="button"
    x-effect="calendar.bind($el, $day.button)"
    {{ $attributes->class([
        'daisy-btn daisy-btn-ghost relative h-9 min-h-0 w-full min-w-0 px-0 font-medium tabular-nums',
        'focus-visible:z-10 focus-visible:outline-2 focus-visible:-outline-offset-2 focus-visible:outline-current',
        'data-[today]:underline data-[today]:decoration-2 data-[today]:underline-offset-4',
        'data-[in-range]:not-data-[selected]:rounded-none data-[in-range]:not-data-[selected]:bg-primary/15',
        'data-[in-hover-range]:not-data-[selected]:rounded-none data-[in-hover-range]:not-data-[selected]:bg-primary/8',
        'data-[in-hover-range]:not-data-[selected]:border-b-primary/50',
        'data-[selected]:bg-primary data-[selected]:text-primary-content',
        'data-[outside-range]:invisible data-[disabled]:opacity-40 data-[disabled]:cursor-not-allowed',
        'data-[range-start]:not-data-[range-end]:rounded-e-none data-[range-end]:not-data-[range-start]:rounded-s-none',
    ]) }}
>
    @if ($slot->isNotEmpty())
        {{ $slot }}
    @else
        <span x-text="$day.number"></span>
    @endif
</button>
