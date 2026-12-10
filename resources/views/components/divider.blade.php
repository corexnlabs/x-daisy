@props(['direction' => 'vertical', 'align' => null, 'color' => null])

<div {{ $attributes->class([
    'divider', $direction === 'horizontal' ? 'divider-horizontal' : 'divider-vertical',
    'divider-start' => $align === 'start', 'divider-end' => $align === 'end',
    ([
        'neutral' => 'divider-neutral',
        'primary' => 'divider-primary',
        'secondary' => 'divider-secondary',
        'accent' => 'divider-accent',
        'info' => 'divider-info',
        'success' => 'divider-success',
        'warning' => 'divider-warning',
        'error' => 'divider-error',
    ][$color] ?? null),
])->merge($slot->isEmpty() ? ['role' => 'separator', 'aria-orientation' => $direction === 'horizontal' ? 'vertical' : 'horizontal'] : []) }}>
    {{ $slot }}
</div>
