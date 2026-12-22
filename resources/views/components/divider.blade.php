@props(['direction' => 'vertical', 'align' => null, 'color' => null])

<div {{ $attributes->class([
    'daisy-divider', $direction === 'horizontal' ? 'daisy-divider-horizontal' : 'daisy-divider-vertical',
    'daisy-divider-start' => $align === 'start', 'daisy-divider-end' => $align === 'end',
    ([
        'neutral' => 'daisy-divider-neutral',
        'primary' => 'daisy-divider-primary',
        'secondary' => 'daisy-divider-secondary',
        'accent' => 'daisy-divider-accent',
        'info' => 'daisy-divider-info',
        'success' => 'daisy-divider-success',
        'warning' => 'daisy-divider-warning',
        'error' => 'daisy-divider-error',
    ][$color] ?? null),
])->merge($slot->isEmpty() ? ['role' => 'separator', 'aria-orientation' => $direction === 'horizontal' ? 'vertical' : 'horizontal'] : []) }}>
    {{ $slot }}
</div>
