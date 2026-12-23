@props(['preset' => null, 'value' => null, 'size' => null, 'variant' => null])

@php
    use XDaisy\Support\Attributes;
    use XDaisy\Support\Modifiers;

    $attributes = Attributes::withDefaultSize($attributes, 'daisy-btn', $size === null ? 'sm' : null);
    if ($variant === null) {
        $classes = preg_split('/\s+/', trim((string) $attributes->get('class', '')));
        $variants = array_map(fn (string $style) => 'daisy-btn-'.$style, Modifiers::BUTTON_VARIANTS);
        $variant = array_intersect($classes, $variants) ? null : 'soft';
    }
@endphp

<x-ui::button x-as="date-preset" :size="$size ?? $attributes->get('size')" :variant="$variant"
    :attributes="$attributes->except('size')->class('h-auto min-h-[max(1.5rem,var(--daisy-size))] max-w-full py-1 text-start whitespace-normal')"
    :preset="$preset" :value="$value">{{ $slot }}</x-ui::button>
