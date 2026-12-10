@props(['label' => null, 'variant' => 'spinner', 'size' => null])

<span {{ $attributes->class([
    'loading motion-reduce:animate-none',
    ([
        'spinner' => 'loading-spinner',
        'dots' => 'loading-dots',
        'ring' => 'loading-ring',
        'ball' => 'loading-ball',
        'bars' => 'loading-bars',
        'infinity' => 'loading-infinity',
    ][$variant] ?? null) ?? 'loading-spinner',
    ([
        'xs' => 'loading-xs',
        'sm' => 'loading-sm',
        'md' => 'loading-md',
        'lg' => 'loading-lg',
        'xl' => 'loading-xl',
    ][$size] ?? null),
])->merge($label === null ? ['aria-hidden' => 'true'] : ['role' => 'status', 'aria-label' => $label]) }}></span>
