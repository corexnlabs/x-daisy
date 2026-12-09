@props(['size' => null, 'variant' => null, 'side' => false])

@php
    use XDaisy\Support\Attributes;

    $bodyAttributes = Attributes::prefixed($attributes, 'body');
    $attributes = Attributes::exceptPrefixed($attributes, 'body');
@endphp

<div {{ $attributes->class([
    'card',
    'card-xs' => $size === 'xs',
    'card-sm' => $size === 'sm',
    'card-md' => $size === 'md',
    'card-lg' => $size === 'lg',
    'card-xl' => $size === 'xl',
    'card-border' => $variant === 'border',
    'card-dash' => $variant === 'dash',
    'card-side' => filter_var($side, FILTER_VALIDATE_BOOLEAN),
]) }}>
    @isset($figure)
        <figure {{ $figure->attributes }}>{{ $figure }}</figure>
    @endisset

    <div {{ $bodyAttributes->class('card-body') }}>
        @isset($title)
            <h2 {{ $title->attributes->class('card-title') }}>{{ $title }}</h2>
        @endisset

        {{ $slot }}

        @isset($actions)
            <div {{ $actions->attributes->class('card-actions') }}>{{ $actions }}</div>
        @endisset
    </div>
</div>
