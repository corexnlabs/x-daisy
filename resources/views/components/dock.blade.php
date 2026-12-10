@props(['size' => null])

<nav {{ $attributes->class(['dock', ([
    'xs' => 'dock-xs [:where(&)]:[font-size:var(--text-xs)]',
    'sm' => 'dock-sm [:where(&)]:[font-size:var(--text-sm)]',
    'md' => 'dock-md [:where(&)]:[font-size:var(--text-base)]',
    'lg' => 'dock-lg [:where(&)]:[font-size:var(--text-lg)]',
    'xl' => 'dock-xl [:where(&)]:[font-size:var(--text-xl)]',
][$size] ?? null)])->merge(['aria-label' => 'Dock']) }}>
    {{ $slot }}
</nav>
