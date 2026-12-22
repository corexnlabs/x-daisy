@props(['size' => null])

<kbd {{ $attributes->class(['daisy-kbd', ([
    'xs' => 'daisy-kbd-xs',
    'sm' => 'daisy-kbd-sm',
    'md' => 'daisy-kbd-md',
    'lg' => 'daisy-kbd-lg',
    'xl' => 'daisy-kbd-xl',
][$size] ?? null)]) }}>{{ $slot }}</kbd>
