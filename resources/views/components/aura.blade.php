@props(['variant' => 'rainbow', 'size' => null, 'glow' => false])

<div {{ $attributes->class([
    'aura', ([
        'rainbow' => 'aura-rainbow',
        'holo' => 'aura-holo',
        'dual' => 'aura-dual',
        'silver' => 'aura-silver',
        'gold' => 'aura-gold',
    ][$variant] ?? null),
    ([
        'xs' => 'aura-xs',
        'sm' => 'aura-sm',
        'md' => 'aura-md',
        'lg' => 'aura-lg',
        'xl' => 'aura-xl',
    ][$size] ?? null), 'aura-glow' => filter_var($glow, FILTER_VALIDATE_BOOLEAN),
    'motion-reduce:[&::before]:animate-none motion-reduce:[&::after]:animate-none',
]) }}>{{ $slot }}</div>
