@props(['shape' => 'squircle', 'half' => null, 'src' => null, 'alt' => ''])

@php
    $classes = [
        'mask',
        ([
            'squircle' => 'mask-squircle',
            'decagon' => 'mask-decagon',
            'diamond' => 'mask-diamond',
            'heart' => 'mask-heart',
            'hexagon' => 'mask-hexagon',
            'hexagon-2' => 'mask-hexagon-2',
            'circle' => 'mask-circle',
            'pentagon' => 'mask-pentagon',
            'star' => 'mask-star',
            'star-2' => 'mask-star-2',
            'triangle' => 'mask-triangle',
            'triangle-2' => 'mask-triangle-2',
            'triangle-3' => 'mask-triangle-3',
            'triangle-4' => 'mask-triangle-4',
        ][$shape] ?? null),
        'mask-half-1' => (string) $half === '1', 'mask-half-2' => (string) $half === '2',
    ];
@endphp

@if ($src !== null)
    <img src="{{ $src }}" alt="{{ $alt }}" {{ $attributes->class($classes) }}>
@else
    <span {{ $attributes->class($classes) }}>{{ $slot }}</span>
@endif
