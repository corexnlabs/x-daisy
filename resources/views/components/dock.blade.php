@props(['size' => null])

<nav {{ $attributes->class(['daisy-dock', ([
    'xs' => 'daisy-dock-xs [:where(&)]:[font-size:var(--text-xs)]',
    'sm' => 'daisy-dock-sm [:where(&)]:[font-size:var(--text-sm)]',
    'md' => 'daisy-dock-md [:where(&)]:[font-size:var(--text-base)]',
    'lg' => 'daisy-dock-lg [:where(&)]:[font-size:var(--text-lg)]',
    'xl' => 'daisy-dock-xl [:where(&)]:[font-size:var(--text-xl)]',
][$size] ?? null)])->merge(['aria-label' => 'Dock']) }}>
    {{ $slot }}
</nav>
