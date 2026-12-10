@props(['direction' => 'horizontal', 'align' => 'start'])

<div {{ $attributes->class([
    'carousel max-w-full motion-reduce:scroll-auto',
    $direction === 'vertical' ? 'carousel-vertical' : 'carousel-horizontal',
    (['start' => 'carousel-start', 'center' => 'carousel-center', 'end' => 'carousel-end'][$align] ?? null),
])->merge(['role' => 'group', 'aria-label' => 'Slides', 'tabindex' => '0']) }}>
    {{ $slot }}
</div>
