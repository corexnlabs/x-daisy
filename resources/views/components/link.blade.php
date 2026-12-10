@props(['color' => null, 'hover' => false])

<a {{ $attributes->class(['link', ([
    'neutral' => 'link-neutral',
    'primary' => 'link-primary',
    'secondary' => 'link-secondary',
    'accent' => 'link-accent',
    'info' => 'link-info',
    'success' => 'link-success',
    'warning' => 'link-warning',
    'error' => 'link-error',
][$color] ?? null), 'link-hover' => filter_var($hover, FILTER_VALIDATE_BOOLEAN)]) }}>
    {{ $slot }}
</a>
