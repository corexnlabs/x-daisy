@props(['label' => null, 'color' => null, 'size' => null])

<span {{ $attributes->class([
    'daisy-status', ([
        'neutral' => 'daisy-status-neutral',
        'primary' => 'daisy-status-primary',
        'secondary' => 'daisy-status-secondary',
        'accent' => 'daisy-status-accent',
        'info' => 'daisy-status-info',
        'success' => 'daisy-status-success',
        'warning' => 'daisy-status-warning',
        'error' => 'daisy-status-error',
    ][$color] ?? null),
    ([
        'xs' => 'daisy-status-xs',
        'sm' => 'daisy-status-sm',
        'md' => 'daisy-status-md',
        'lg' => 'daisy-status-lg',
        'xl' => 'daisy-status-xl',
    ][$size] ?? null),
])->merge($label === null ? ['aria-hidden' => 'true'] : ['role' => 'img', 'aria-label' => $label]) }}></span>
