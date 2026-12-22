@props(['direction' => 'horizontal', 'align' => 'start'])

<div {{ $attributes->class([
    'daisy-carousel max-w-full motion-reduce:scroll-auto',
    $direction === 'vertical' ? 'daisy-carousel-vertical' : 'daisy-carousel-horizontal',
    (['start' => 'daisy-carousel-start', 'center' => 'daisy-carousel-center', 'end' => 'daisy-carousel-end'][$align] ?? null),
])->merge(['role' => 'group', 'aria-label' => 'Slides', 'tabindex' => '0']) }}>
    {{ $slot }}
</div>
