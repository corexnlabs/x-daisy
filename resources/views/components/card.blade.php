@props(['size' => null, 'variant' => null, 'side' => false])

@php
    use XDaisy\Support\Attributes;

    $bodyAttributes = Attributes::prefixed($attributes, 'body');
    $attributes = Attributes::exceptPrefixed($attributes, 'body');
@endphp

<div {{ $attributes->class([
    'daisy-card',
    'daisy-card-xs' => $size === 'xs',
    'daisy-card-sm' => $size === 'sm',
    'daisy-card-md' => $size === 'md',
    'daisy-card-lg' => $size === 'lg',
    'daisy-card-xl' => $size === 'xl',
    'daisy-card-border' => $variant === 'border',
    'daisy-card-dash' => $variant === 'dash',
    'daisy-card-side' => filter_var($side, FILTER_VALIDATE_BOOLEAN),
]) }}>
    @isset($figure)
        <figure {{ $figure->attributes }}>{{ $figure }}</figure>
    @endisset

    <div {{ $bodyAttributes->class('daisy-card-body') }}>
        @isset($title)
            <h2 {{ $title->attributes->class('daisy-card-title') }}>{{ $title }}</h2>
        @endisset

        {{ $slot }}

        @isset($actions)
            <div {{ $actions->attributes->class('daisy-card-actions') }}>{{ $actions }}</div>
        @endisset
    </div>
</div>
