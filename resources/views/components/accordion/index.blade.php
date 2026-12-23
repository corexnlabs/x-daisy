@props(['name' => null])

@php
    if (! is_string($name) || trim($name) === '') {
        throw new InvalidArgumentException('Accordion requires a non-empty name.');
    }
@endphp

<div {{ $attributes->class('grid gap-2') }}>
    {{ $slot }}
</div>
