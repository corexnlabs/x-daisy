@props(['size' => null])

<kbd {{ $attributes->class(['kbd', ([
    'xs' => 'kbd-xs',
    'sm' => 'kbd-sm',
    'md' => 'kbd-md',
    'lg' => 'kbd-lg',
    'xl' => 'kbd-xl',
][$size] ?? null)]) }}>{{ $slot }}</kbd>
