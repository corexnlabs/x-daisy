@props(['axis' => 'both', 'scrollbar' => 'always', 'label' => null, 'indicator' => 'auto', 'shadows' => null])

@php
    use XDaisy\Support\Attributes;

    $revealsScrollbar = in_array($scrollbar, ['hover', 'focus', 'hover-focus'], true);
    $indicator = match ($indicator) {
        'chevron', 'shadow', 'none' => $indicator,
        default => $shadows === null
            ? ($revealsScrollbar ? 'chevron' : 'none')
            : (filter_var($shadows, FILTER_VALIDATE_BOOLEAN) ? 'shadow' : 'none'),
    };
    $viewport = Attributes::prefixed($attributes, 'viewport')->merge(['tabindex' => '0']);
    if ($label !== null && ! $viewport->has('aria-label') && ! $viewport->has('aria-labelledby')) {
        $viewport = $viewport->merge(['aria-label' => $label]);
    }
    if ($viewport->has('aria-label') || $viewport->has('aria-labelledby')) {
        $viewport = $viewport->merge(['role' => 'region']);
    }
@endphp

<div {{ Attributes::exceptPrefixed($attributes, 'viewport')->class(['grid min-h-0 min-w-0 grid-rows-[minmax(0,1fr)]', 'relative' => $indicator !== 'none']) }}>
    <div data-scroll-area-viewport {{ $viewport->except('data-scroll-area-viewport')->class([
        'relative min-h-0 min-w-0 rounded-[inherit] focus-visible:outline-2 focus-visible:-outline-offset-2 focus-visible:outline-primary',
        '[--scroll-area-thumb:color-mix(in_oklab,var(--color-base-content)_45%,transparent)] [scrollbar-color:var(--scroll-area-thumb)_transparent] forced-colors:[scrollbar-color:auto]',
        'overflow-y-auto overflow-x-hidden [scrollbar-gutter:stable]' => $axis === 'vertical',
        'overflow-x-auto overflow-y-hidden' => $axis === 'horizontal',
        'overflow-auto [scrollbar-gutter:stable]' => ! in_array($axis, ['vertical', 'horizontal'], true),
        '[@media(hover:hover)_and_(pointer:fine)_and_(forced-colors:none)]:[scrollbar-color:transparent_transparent]' => $revealsScrollbar,
        '[@media(hover:hover)_and_(pointer:fine)_and_(forced-colors:none)]:hover:[scrollbar-color:var(--scroll-area-thumb)_transparent]' => in_array($scrollbar, ['hover', 'hover-focus'], true),
        '[@media(hover:hover)_and_(pointer:fine)_and_(forced-colors:none)]:focus-within:[scrollbar-color:var(--scroll-area-thumb)_transparent]' => in_array($scrollbar, ['focus', 'hover-focus'], true),
    ]) }}>
        {{ $slot }}
    </div>
    @if ($indicator !== 'none')
        <div x-as="scroll-area" data-scroll-area-indicator="{{ $indicator }}"
            @if ($indicator === 'shadow') aria-hidden="true" @endif
            x-bind:style="$scrollArea.bounds"
            @class([
                'pointer-events-none absolute z-[1] size-0 overflow-hidden rounded-[inherit] forced-colors:hidden',
                '[--scroll-area-shadow:color-mix(in_oklab,var(--color-base-300)_30%,black)]' => $indicator === 'shadow',
            ])>
            @foreach ([
                'top' => ['inset-x-0 top-0 h-6 bg-linear-to-b', 'left-1/2 top-1 -translate-x-1/2', __('Scroll up')],
                'right' => ['inset-y-0 right-0 w-6 bg-linear-to-l', 'right-1 top-1/2 -translate-y-1/2', __('Scroll right')],
                'bottom' => ['inset-x-0 bottom-0 h-6 bg-linear-to-t', 'bottom-1 left-1/2 -translate-x-1/2', __('Scroll down')],
                'left' => ['inset-y-0 left-0 w-6 bg-linear-to-r', 'left-1 top-1/2 -translate-y-1/2', __('Scroll left')],
            ] as $edge => [$gradient, $position, $actionLabel])
                @if ($indicator === 'shadow')
                    <span data-scroll-edge="{{ $edge }}" x-bind:data-visible="$scrollArea.edges.{{ $edge }} ? 'true' : null"
                        class="absolute from-(--scroll-area-shadow)/45 via-(--scroll-area-shadow)/18 via-45% to-transparent opacity-0 data-[visible=true]:opacity-100 {{ $gradient }}"></span>
                @else
                    <x-ui::button size="xs" shape="square" variant="ghost" hidden
                        data-scroll-edge="{{ $edge }}" :aria-label="$actionLabel"
                        x-bind:hidden="! $scrollArea.edges.{{ $edge }}"
                        x-on:click="$scrollArea.scroll('{{ $edge }}')"
                        class="pointer-events-auto absolute size-7 border-base-300 bg-base-200/95 p-0 focus-visible:outline-primary {{ $position }}">
                        @switch($edge)
                            @case('top') <x-ui::icon name="chevron-up" class="size-4" /> @break
                            @case('right') <x-ui::icon name="chevron-right" class="size-4" /> @break
                            @case('bottom') <x-ui::icon name="chevron-down" class="size-4" /> @break
                            @case('left') <x-ui::icon name="chevron-left" class="size-4" /> @break
                        @endswitch
                    </x-ui::button>
                @endif
            @endforeach
        </div>
    @endif
</div>
