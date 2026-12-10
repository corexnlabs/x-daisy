@props([
    'data' => [],
    'width' => 100,
    'height' => 28,
    'strokeWidth' => 1.5,
    'area' => true,
    'color' => 'primary',
])

@php
    use XDaisy\Support\Attributes;
    use XDaisy\Support\Modifiers;
    use XDaisy\Support\Sparkline;

    $plot = Sparkline::plot(is_iterable($data) ? $data : [], $width, $height, $strokeWidth);
    $svg = Attributes::exceptPrefixed($attributes, 'line', 'area')->except(['role', 'aria-hidden', 'viewBox']);
    $named = ($svg->get('aria-label') || $svg->get('aria-labelledby'))
        && ! filter_var($attributes->get('aria-hidden'), FILTER_VALIDATE_BOOLEAN);
    if (! $named) {
        $svg = $svg->except(['aria-label', 'aria-labelledby']);
    }
    $lineAttributes = Attributes::prefixed($attributes, 'line');
@endphp

@if ($plot['count'] === 0)
    {{ $empty ?? '' }}
@else
    <svg
        width="{{ $plot['width'] }}" height="{{ $plot['height'] }}"
        viewBox="0 0 {{ $plot['width'] }} {{ $plot['height'] }}"
        @if ($named) role="img" @else aria-hidden="true" @endif
        {{ $svg->class(['inline-block max-w-full align-middle', Modifiers::textColor($color)]) }}
    >
        @if ($plot['count'] === 1)
            <circle cx="{{ $plot['width'] / 2 }}" cy="{{ $plot['height'] / 2 }}" r="{{ $plot['stroke'] / 2 }}"
                {{ $lineAttributes->except(['cx', 'cy', 'r'])->merge(['fill' => 'currentColor']) }} />
        @else
            @if (filter_var($area, FILTER_VALIDATE_BOOLEAN))
                <path d="{{ $plot['area'] }}" {{ Attributes::prefixed($attributes, 'area')->except('d')
                    ->merge(['fill' => 'currentColor', 'fill-opacity' => '0.14']) }} />
            @endif
            <path d="{{ $plot['line'] }}" {{ $lineAttributes->except('d')->merge([
                'fill' => 'none',
                'stroke' => 'currentColor',
                'stroke-width' => $plot['stroke'],
                'stroke-linecap' => 'round',
                'stroke-linejoin' => 'round',
            ]) }} />
        @endif
    </svg>
@endif
