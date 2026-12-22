@props(['variant' => 'rainbow', 'size' => null, 'glow' => false])

<div {{ $attributes->class([
    'daisy-aura', ([
        'rainbow' => 'daisy-aura-rainbow',
        'holo' => 'daisy-aura-holo',
        'dual' => 'daisy-aura-dual',
        'silver' => 'daisy-aura-silver',
        'gold' => 'daisy-aura-gold',
    ][$variant] ?? null),
    ([
        'xs' => 'daisy-aura-xs',
        'sm' => 'daisy-aura-sm',
        'md' => 'daisy-aura-md',
        'lg' => 'daisy-aura-lg',
        'xl' => 'daisy-aura-xl',
    ][$size] ?? null), 'daisy-aura-glow' => filter_var($glow, FILTER_VALIDATE_BOOLEAN),
    'motion-reduce:[&::before]:animate-none motion-reduce:[&::after]:animate-none',
]) }}>{{ $slot }}</div>
