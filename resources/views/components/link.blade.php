@props(['color' => null, 'hover' => false])

<a {{ $attributes->class(['daisy-link', ([
    'neutral' => 'daisy-link-neutral',
    'primary' => 'daisy-link-primary',
    'secondary' => 'daisy-link-secondary',
    'accent' => 'daisy-link-accent',
    'info' => 'daisy-link-info',
    'success' => 'daisy-link-success',
    'warning' => 'daisy-link-warning',
    'error' => 'daisy-link-error',
][$color] ?? null), 'daisy-link-hover' => filter_var($hover, FILTER_VALIDATE_BOOLEAN)]) }}>
    {{ $slot }}
</a>
