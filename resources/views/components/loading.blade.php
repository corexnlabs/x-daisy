@props(['label' => null, 'variant' => 'spinner', 'size' => null])

<span {{ $attributes->class([
    'daisy-loading motion-reduce:animate-none',
    ([
        'spinner' => 'daisy-loading-spinner',
        'dots' => 'daisy-loading-dots',
        'ring' => 'daisy-loading-ring',
        'ball' => 'daisy-loading-ball',
        'bars' => 'daisy-loading-bars',
        'infinity' => 'daisy-loading-infinity',
    ][$variant] ?? null) ?? 'daisy-loading-spinner',
    ([
        'xs' => 'daisy-loading-xs',
        'sm' => 'daisy-loading-sm',
        'md' => 'daisy-loading-md',
        'lg' => 'daisy-loading-lg',
        'xl' => 'daisy-loading-xl',
    ][$size] ?? null),
])->merge($label === null ? ['aria-hidden' => 'true'] : ['role' => 'status', 'aria-label' => $label]) }}></span>
