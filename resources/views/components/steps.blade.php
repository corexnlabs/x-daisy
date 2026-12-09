@props(['direction' => 'horizontal'])

<ol {{ $attributes->class([
    'steps',
    'steps-horizontal' => $direction === 'horizontal',
    'steps-vertical' => $direction === 'vertical',
]) }}>
    {{ $slot }}
</ol>
