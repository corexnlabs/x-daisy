@props(['shape' => 'squircle', 'half' => null, 'src' => null, 'alt' => ''])

@php
    $classes = [
        'daisy-mask',
        ([
            'squircle' => 'daisy-mask-squircle',
            'decagon' => 'daisy-mask-decagon',
            'diamond' => 'daisy-mask-diamond',
            'heart' => 'daisy-mask-heart',
            'hexagon' => 'daisy-mask-hexagon',
            'hexagon-2' => 'daisy-mask-hexagon-2',
            'circle' => 'daisy-mask-circle',
            'pentagon' => 'daisy-mask-pentagon',
            'star' => 'daisy-mask-star',
            'star-2' => 'daisy-mask-star-2',
            'triangle' => 'daisy-mask-triangle',
            'triangle-2' => 'daisy-mask-triangle-2',
            'triangle-3' => 'daisy-mask-triangle-3',
            'triangle-4' => 'daisy-mask-triangle-4',
        ][$shape] ?? null),
        'daisy-mask-half-1' => (string) $half === '1', 'daisy-mask-half-2' => (string) $half === '2',
    ];
@endphp

@if ($src !== null)
    <img src="{{ $src }}" alt="{{ $alt }}" {{ $attributes->class($classes) }}>
@else
    <span {{ $attributes->class($classes) }}>{{ $slot }}</span>
@endif
