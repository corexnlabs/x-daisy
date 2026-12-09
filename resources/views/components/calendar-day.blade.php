<button
    type="button"
    x-effect="calendar.bind($el, $day.button)"
    {{ $attributes->class([
        'btn btn-ghost h-9 min-h-0 w-full min-w-0 px-0 font-normal outline-offset-0',
        'data-[today]:underline data-[today]:decoration-2',
        'data-[in-range]:bg-primary/15 data-[in-hover-range]:bg-primary/15',
        'data-[selected]:bg-primary data-[selected]:text-primary-content',
        'data-[outside-range]:invisible data-[disabled]:opacity-35 data-[disabled]:cursor-not-allowed',
        'data-[range-start]:rounded-e-none data-[range-end]:rounded-s-none',
    ]) }}
>
    @if ($slot->isNotEmpty())
        {{ $slot }}
    @else
        <span x-text="$day.number"></span>
    @endif
</button>
