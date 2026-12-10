@props(['direction' => 'horizontal'])

<div {{ $attributes->class(['join', 'join-horizontal' => $direction === 'horizontal', 'join-vertical' => $direction === 'vertical']) }}>
    {{ $slot }}
</div>
