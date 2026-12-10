@props(['size' => null])

<nav {{ $attributes->class(['dock', ([
    'xs' => 'dock-xs',
    'sm' => 'dock-sm',
    'md' => 'dock-md',
    'lg' => 'dock-lg',
    'xl' => 'dock-xl',
][$size] ?? null)])->merge(['aria-label' => 'Dock']) }}>
    {{ $slot }}
</nav>
