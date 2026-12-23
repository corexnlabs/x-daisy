@props(['direction' => 'horizontal'])

<div {{ $attributes->class([
    'daisy-stats',
    'daisy-stats-horizontal' => $direction === 'horizontal',
    'daisy-stats-vertical' => $direction === 'vertical',
]) }}>
    {{ $slot }}
</div>
