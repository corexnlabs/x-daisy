@props(['name'])

@php
    $attributes = $attributes->except('name');
@endphp

<span
    @unless ($attributes->has('aria-label')) aria-hidden="true" @endunless
    {{ $attributes->class([\XDaisy\Support\Icon::className($name), 'shrink-0']) }}
></span>
