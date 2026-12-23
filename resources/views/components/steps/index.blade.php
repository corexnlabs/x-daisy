@props(['direction' => 'horizontal'])

<ol {{ $attributes->class([
    'daisy-steps',
    'daisy-steps-horizontal' => $direction === 'horizontal',
    'daisy-steps-vertical' => $direction === 'vertical',
]) }}>
    {{ $slot }}
</ol>
