@props(['direction' => 'horizontal'])

<div {{ $attributes->class(['daisy-join', 'daisy-join-horizontal' => $direction === 'horizontal', 'daisy-join-vertical' => $direction === 'vertical']) }}>
    {{ $slot }}
</div>
