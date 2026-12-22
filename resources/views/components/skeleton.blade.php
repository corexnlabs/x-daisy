@props(['text' => false])

<div {{ $attributes->class([
    'daisy-skeleton motion-reduce:animate-none', 'daisy-skeleton-text' => filter_var($text, FILTER_VALIDATE_BOOLEAN),
])->merge(['aria-hidden' => 'true']) }}>{{ $slot }}</div>
