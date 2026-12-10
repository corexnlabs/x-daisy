@props(['text' => false])

<div {{ $attributes->class([
    'skeleton motion-reduce:animate-none', 'skeleton-text' => filter_var($text, FILTER_VALIDATE_BOOLEAN),
])->merge(['aria-hidden' => 'true']) }}>{{ $slot }}</div>
