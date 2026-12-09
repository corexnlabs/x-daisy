@props(['direction' => 'horizontal'])

<div {{ $attributes->class([
    'stats',
    'stats-horizontal' => $direction === 'horizontal',
    'stats-vertical' => $direction === 'vertical',
]) }}>
    {{ $slot }}
</div>
