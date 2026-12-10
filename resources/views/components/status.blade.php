@props(['label' => null, 'color' => null, 'size' => null])

<span {{ $attributes->class([
    'status', ([
        'neutral' => 'status-neutral',
        'primary' => 'status-primary',
        'secondary' => 'status-secondary',
        'accent' => 'status-accent',
        'info' => 'status-info',
        'success' => 'status-success',
        'warning' => 'status-warning',
        'error' => 'status-error',
    ][$color] ?? null),
    ([
        'xs' => 'status-xs',
        'sm' => 'status-sm',
        'md' => 'status-md',
        'lg' => 'status-lg',
        'xl' => 'status-xl',
    ][$size] ?? null),
])->merge($label === null ? ['aria-hidden' => 'true'] : ['role' => 'img', 'aria-label' => $label]) }}></span>
